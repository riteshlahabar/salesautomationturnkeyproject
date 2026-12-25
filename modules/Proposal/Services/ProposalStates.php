<?php

namespace Modules\Proposal\Services;

use Modules\IntentScore\Models\SentVersion;
use Modules\Proposal\Enums\ProposalState;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalVersion;

/** Puts together what people see of a version: its own status, the newest solution and the sending. */
class ProposalStates
{
    public function __construct(private readonly Freshness $freshness) {}

    public function newest(Proposal $proposal): ProposalState
    {
        return $this->of($proposal->latestVersion->setRelation('proposal', $proposal));
    }

    public function of(ProposalVersion $version): ProposalState
    {
        $proposal = $version->proposal;

        return match (true) {
            $this->sending($version) !== null => ProposalState::Sent,
            $proposal->latestVersion->isNot($version) => ProposalState::Replaced,
            $version->status === VersionStatus::Writing => ProposalState::BeingWritten,
            $version->status === VersionStatus::Failed => ProposalState::WritingFailed,
            $this->freshness->problem($version) !== null => ProposalState::OutOfDate,
            $version->status === VersionStatus::Waiting => ProposalState::WaitingForApproval,
            $version->status === VersionStatus::SentBack => ProposalState::SentBack,
            $proposal->sent?->failure_reason !== null => ProposalState::SendingFailed,
            default => ProposalState::Sending,
        };
    }

    /** When this version arrived in the portal. */
    public function sending(ProposalVersion $version): ?SentVersion
    {
        return $version->proposal->sent?->versions->firstWhere('version', $version->version);
    }
}
