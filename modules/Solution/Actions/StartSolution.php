<?php

namespace Modules\Solution\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Leads\Models\Business;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Jobs\BuildSolution;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\SolutionRepository;

/** Puts the solution of a business in the queue. One research version never gets a second solution. */
class StartSolution
{
    public function __construct(private readonly SolutionRepository $solutions) {}

    /**
     * @param  bool  $retryFailed  A person asks again. A repeated event never does, because the AI may already be paid.
     * @return Solution|null Null when the business has no finished research that qualifies
     */
    public function handle(int $businessId, bool $retryFailed = false): ?Solution
    {
        return DB::transaction(function () use ($businessId, $retryFailed): ?Solution {
            // The lock makes a second call for the same business wait until this one is saved.
            Business::query()->lockForUpdate()->find($businessId);
            $dossier = $this->solutions->qualifiedDossier($businessId);

            if ($dossier === null) {
                return null;
            }

            $solution = $this->solutions->forDossier($dossier->id) ?? $this->solutions->createVersion($dossier);

            if ($solution->status === SolutionStatus::Failed && $retryFailed) {
                $solution->update(['status' => SolutionStatus::Designing, 'status_reason' => null]);
            }

            if ($solution->status !== SolutionStatus::Failed && $solution->announced_at === null) {
                BuildSolution::dispatch($solution->id)->afterCommit();
            }

            return $solution;
        });
    }
}
