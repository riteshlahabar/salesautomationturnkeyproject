<?php

namespace Modules\Solution\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\SolutionRepository;
use Modules\Solution\Services\PriceRights;

/** A person chooses the minimum price when none could be matched. The solution then gets its price. */
class ChooseMinimumPrice
{
    public function __construct(
        private readonly PriceRights $rights,
        private readonly SolutionRepository $solutions,
        private readonly AuditRecorder $audit,
        private readonly RunSolution $run,
    ) {}

    public function handle(User $administrator, int $solutionId, MinimumPrice $minimumPrice): Solution
    {
        $this->rights->require($administrator);

        if (! $minimumPrice->is_active) {
            throw new ActionRefused('This minimum price is switched off.');
        }

        DB::transaction(function () use ($solutionId, $minimumPrice): void {
            $solution = $this->solutions->lock($solutionId);

            if ($solution->status !== SolutionStatus::NeedsPerson) {
                throw new ActionRefused('This solution is not waiting for a minimum price.');
            }

            $previous = MinimumPrice::query()->find($solution->chosen_minimum_price_id);
            $solution->update(['chosen_minimum_price_id' => $minimumPrice->id]);
            $this->audit->change(AuditAction::Updated, $solution, $previous === null ? [] : ['minimum_price' => $previous->solution], ['minimum_price' => $minimumPrice->solution]);
        });

        $this->run->handle($solutionId);

        return Solution::query()->findOrFail($solutionId);
    }
}
