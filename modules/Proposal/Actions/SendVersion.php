<?php

namespace Modules\Proposal\Actions;

use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\IntentScore\Actions\RequestSending;
use Modules\Proposal\Models\ProposalVersion;

/** Hands an approved version to the IntentScore module. Only ApproveProposal and SendAgain call it. */
class SendVersion
{
    public function __construct(
        private readonly RequestSending $sending,
        private readonly AuditRecorder $audit,
    ) {}

    public function handle(ProposalVersion $version): void
    {
        $this->sending->handle($version->proposal_id, $version->version);
        $this->audit->change(AuditAction::SendingStarted, $version->proposal, new: ['version' => $version->version]);
    }
}
