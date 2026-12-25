<?php

namespace Modules\IntentScore\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Modules\IntentScore\Actions\ReportProposalStep;
use Modules\IntentScore\Data\ProposalToPublish;
use Modules\IntentScore\Data\PublishedProposal;
use Modules\IntentScore\Exceptions\PortalException;
use Modules\IntentScore\Exceptions\PortalUnavailable;
use Modules\IntentScore\Exceptions\VersionOutdated;
use Modules\IntentScore\Repositories\SentProposalRepository;
use Modules\Leads\Enums\BusinessStatus;

/**
 * Puts a proposal in the portal, or replaces it there by a newer version. Sending the same
 * proposal again gives the same link. This waits for the portal: from a screen, queue the
 * SendProposal job instead. Do not call it inside a database transaction.
 */
class ProposalPublisher
{
    public function __construct(
        private readonly PortalClient $portal,
        private readonly SentProposalRepository $proposals,
        private readonly ReportProposalStep $step,
    ) {}

    /** @throws PortalException */
    public function publish(ProposalToPublish $proposal): PublishedProposal
    {
        // One at a time per proposal, so an old version can never arrive after a new one.
        $lock = Cache::lock("intentscore:send:{$proposal->proposalId}", config('intentscore.sending_lock_seconds'));

        try {
            return $lock->block(config('intentscore.sending_lock_wait_seconds'), fn (): PublishedProposal => $this->send($proposal));
        } catch (LockTimeoutException) {
            throw new PortalUnavailable('This proposal is being sent right now. Try again in a minute.');
        }
    }

    private function send(ProposalToPublish $proposal): PublishedProposal
    {
        $sent = $this->proposals->forProposal($proposal->proposalId);

        if ($proposal->version < ($this->proposals->latestVersion($sent) ?? 0)) {
            throw new VersionOutdated('A newer version of this proposal was already sent.');
        }

        $published = $this->portal->publish($proposal, $sent->external_id);
        $this->proposals->saveSending($sent, $proposal->version, $published);
        $this->step->handle($proposal->proposalId, BusinessStatus::ProposalSent);

        return $published;
    }
}
