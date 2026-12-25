<?php

namespace Modules\Proposal\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Proposal\Data\ResultInput;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Models\ProposalResult;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Shared\Exceptions\ActionRefused;

/** A person records or corrects how a sent proposal ended. The versions stay as they are. */
class RecordResult
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly AuditRecorder $audit,
    ) {}

    /** @throws ActionRefused */
    public function handle(User $user, int $proposalId, ResultInput $input): ProposalResult
    {
        if ($user->cannot('recordResult', Proposal::class)) {
            throw new ActionRefused('You are not allowed to record a result.');
        }

        return DB::transaction(function () use ($user, $proposalId, $input): ProposalResult {
            $proposal = $this->proposals->lockSent($proposalId);
            $result = $proposal->result()->firstOrNew();
            $old = $result->recordedValues();
            $result->fill($input->values());

            if ($result->isClean()) {
                return $result;
            }

            if ($result->isDirty('outcome')) {
                $result->decided_at = now();
            }

            $result->fill(['recorded_by' => $user->id])->save();
            $this->audit->change(AuditAction::ResultRecorded, $proposal, $old, $result->recordedValues());

            return $result;
        });
    }
}
