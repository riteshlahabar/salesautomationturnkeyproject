<?php

namespace Modules\Solution\Services;

use Modules\Demo\Contracts\DemoSpecSource;
use Modules\Demo\Data\DemoSpec;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Models\Solution;

/** Gives the Demo module its part of the design. The text was cleaned when it was saved. */
class SavedDemoSpec implements DemoSpecSource
{
    public function forSolution(int $solutionId): DemoSpec
    {
        $solution = Solution::query()->findOrFail($solutionId);
        $demo = $solution->demo ?? throw new ActionRefused('This solution is not designed yet.');

        return new DemoSpec(
            $solution->id,
            $solution->business_id,
            $demo['title'],
            $demo['summary'],
            $demo['screens'],
            $demo['workflows'],
            $demo['simulated'],
        );
    }
}
