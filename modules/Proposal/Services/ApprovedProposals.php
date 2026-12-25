<?php

namespace Modules\Proposal\Services;

use Modules\Demo\Exceptions\DamagedDemoFile;
use Modules\Demo\Services\DemoFiles;
use Modules\IntentScore\Contracts\ProposalSource;
use Modules\IntentScore\Data\ProposalToPublish;
use Modules\IntentScore\Exceptions\ProposalRefused;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Repositories\ProposalRepository;

/** Gives the portal an approved version, exactly as it was approved, or nothing at all. */
class ApprovedProposals implements ProposalSource
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly Freshness $freshness,
        private readonly DemoFiles $demos,
    ) {}

    /** @throws ProposalRefused when it may not be sent any more */
    public function toPublish(int $proposalId, int $version): ProposalToPublish
    {
        $approved = $this->proposals->version($proposalId, $version);
        $problem = $this->problem($approved);

        if ($problem !== null) {
            throw new ProposalRefused(['proposal' => $problem]);
        }

        ['business_name' => $businessName] = $details = $approved->details;
        unset($details['business_name']);

        return new ProposalToPublish(
            $proposalId,
            $version,
            $businessName,
            $approved->essentials_price_paise,
            $approved->plus_price_paise,
            $this->html($approved),
            [...$details, ...$approved->fields],
        );
    }

    /** Looked at again here, because hours can pass between the approval and the sending. */
    private function problem(?ProposalVersion $version): ?string
    {
        return match (true) {
            $version?->status !== VersionStatus::Approved => 'This version is not approved.',
            ! $this->proposals->isNewest($version) => 'There is a newer version, which needs its own approval.',
            default => $this->freshness->problem($version),
        };
    }

    private function html(ProposalVersion $version): string
    {
        try {
            return $this->demos->read($version->demoVersion);
        } catch (DamagedDemoFile) {
            throw new ProposalRefused(['html_page' => 'The file of the demo is missing or was changed.']);
        }
    }
}
