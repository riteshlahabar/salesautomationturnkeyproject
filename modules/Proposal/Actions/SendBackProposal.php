<?php

namespace Modules\Proposal\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Proposal\Enums\VersionStatus;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Shared\Exceptions\ActionRefused;

/** The version is not good enough. The next one needs its own approval. */
class SendBackProposal
{
    public const int LONGEST_REASON = 500;

    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly AuditRecorder $audit,
    ) {}

    /**
     * @throws ActionRefused
     * @throws ValidationException for "reason"
     */
    public function handle(User $user, int $versionId, string $reason): ProposalVersion
    {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > self::LONGEST_REASON) {
            throw ValidationException::withMessages(['reason' => 'Write the reason, in at most '.self::LONGEST_REASON.' characters.']);
        }

        return DB::transaction(function () use ($user, $versionId, $reason): ProposalVersion {
            $version = $this->proposals->lockNewest($versionId);

            if ($version->status !== VersionStatus::Waiting) {
                throw new ActionRefused('This version is not waiting for approval.');
            }

            $version->update([
                'status' => VersionStatus::SentBack,
                'sent_back_reason' => $reason,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ]);
            $this->audit->change(AuditAction::SentBack, $version->proposal, new: ['version' => $version->version, 'reason' => $reason]);

            return $version;
        });
    }
}
