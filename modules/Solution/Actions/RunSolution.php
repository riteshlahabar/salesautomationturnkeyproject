<?php

namespace Modules\Solution\Actions;

use Modules\Leads\Actions\ReportBusinessStep;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Events\SolutionReady;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\PricingSettingRepository;

/** Runs the steps that are not finished yet, so it can be repeated without paying the AI twice. */
class RunSolution
{
    public function __construct(
        private readonly PricingSettingRepository $settings,
        private readonly DesignSolution $design,
        private readonly PriceSolution $price,
        private readonly ReportBusinessStep $step,
    ) {}

    public function handle(int $solutionId): void
    {
        $solution = Solution::query()->find($solutionId);

        if ($solution === null) {
            return;
        }

        if ($solution->designed_at === null) {
            // Wrong settings must show up before anything is paid for.
            $this->settings->rates();
            $this->design->handle($solution);
        }

        $this->announce($this->price->handle($solution->id));
    }

    private function announce(Solution $solution): void
    {
        if ($solution->status === SolutionStatus::Ready && $solution->announced_at === null) {
            $this->step->handle($solution->business_id, BusinessStatus::SolutionReady);
            event(new SolutionReady($solution->id));
            $solution->update(['announced_at' => now()]);
        }
    }
}
