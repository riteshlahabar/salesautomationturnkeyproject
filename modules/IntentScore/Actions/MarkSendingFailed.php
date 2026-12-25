<?php

namespace Modules\IntentScore\Actions;

use Illuminate\Support\Str;
use Modules\IntentScore\Exceptions\PortalException;
use Modules\IntentScore\Repositories\SentProposalRepository;
use Throwable;

class MarkSendingFailed
{
    public function __construct(private readonly SentProposalRepository $proposals) {}

    public function handle(int $proposalId, int $version, ?Throwable $exception): void
    {
        $sent = $this->proposals->forProposal($proposalId);

        // This version, or a newer one, arrived in the meantime.
        if ($version <= ($this->proposals->latestVersion($sent) ?? 0)) {
            return;
        }

        // Other errors can carry SQL or paths, so only our own messages are shown to people.
        $reason = $exception instanceof PortalException
            ? $exception->getMessage()
            : 'Sending the proposal stopped because of a technical error. See the application log.';

        $sent->update(['failure_reason' => Str::limit($reason, 490)]);
    }
}
