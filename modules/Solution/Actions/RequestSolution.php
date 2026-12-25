<?php

namespace Modules\Solution\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Leads\Models\Business;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\SolutionRepository;

/** A person asks for a failed solution again. An old page or a double click never pays for something nobody asked for. */
class RequestSolution
{
    public function __construct(
        private readonly SolutionRepository $solutions,
        private readonly StartSolution $startSolution,
        private readonly AuditRecorder $audit,
    ) {}

    /** @throws ActionRefused */
    public function handle(User $user, int $solutionId): void
    {
        if ($user->cannot('create', Solution::class)) {
            throw new ActionRefused('You are not allowed to design a solution.');
        }

        DB::transaction(function () use ($solutionId): void {
            $businessId = Solution::query()->findOrFail($solutionId)->business_id;
            // The same lock order as in StartSolution.
            Business::query()->lockForUpdate()->find($businessId);
            $solution = $this->solutions->lock($solutionId);

            if ($solution->status !== SolutionStatus::Failed) {
                throw new ActionRefused('This solution has not failed, so it is not designed again.');
            }

            if ($this->solutions->qualifiedDossier($businessId)?->id !== $solution->dossier_id) {
                throw new ActionRefused('There is newer research for this business, so this old version is not designed again.');
            }

            $started = $this->startSolution->handle($businessId, retryFailed: true);
            $this->audit->change(AuditAction::Updated, $started, ['status' => SolutionStatus::Failed], ['status' => $started->status]);
        });
    }
}
