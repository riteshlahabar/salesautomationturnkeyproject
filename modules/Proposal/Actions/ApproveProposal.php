<?php

namespace Modules\Proposal\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Proposal\Services\ProposalChecker;
use Modules\Shared\Exceptions\ActionRefused;

/** A person approves the version they have seen, and only then it is sent. */
class ApproveProposal
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly ProposalChecker $checker,
        private readonly SendVersion $send,
        private readonly AuditRecorder $audit,
    ) {}

    /** @throws ActionRefused */
    public function handle(User $user, int $versionId): ProposalVersion
    {
        return DB::transaction(function () use ($user, $versionId): ProposalVersion {
            $version = $this->proposals->lockNewest($versionId);

            if ($version->status !== VersionStatus::Waiting) {
                throw new ActionRefused('This version is not waiting for approval.');
            }

            $problems = $this->checker->problems($version);

            if ($problems !== []) {
                throw new ActionRefused('This version cannot be approved. '.$problems[0]);
            }

            $version->update(['status' => VersionStatus::Approved, 'decided_by' => $user->id, 'decided_at' => now()]);
            $this->audit->change(AuditAction::Approved, $version->proposal, new: [
                'version' => $version->version,
                'essentials_price_paise' => $version->essentials_price_paise,
                'plus_price_paise' => $version->plus_price_paise,
            ]);
            $this->send->handle($version);

            return $version;
        });
    }
}
