<?php

namespace Modules\Solution\Services;

use Modules\Demo\Contracts\DemoSpecSource;
use Modules\Demo\Data\DemoSpec;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Models\Solution;
use Modules\Solution\Models\SolutionModule;

/** Gives the Demo module its part of the design. The text was cleaned when it was saved. */
class SavedDemoSpec implements DemoSpecSource
{
    public function __construct(private readonly SolutionKinds $kinds) {}

    public function forSolution(int $solutionId): DemoSpec
    {
        $solution = Solution::query()->with(['modules', 'dossier.opportunities'])->findOrFail($solutionId);
        $demo = $solution->demo ?? throw new ActionRefused('This solution is not designed yet.');

        return new DemoSpec(
            $solution->id,
            $solution->business_id,
            $demo['title'],
            $demo['summary'],
            $demo['screens'],
            $demo['workflows'],
            $demo['simulated'],
            array_column($this->kinds->ofMain($solution), 'value'),
            $solution->modules->map($this->words(...))->values()->all(),
        );
    }

    /** Main and optional modules alike: the demo may show both. */
    private function words(SolutionModule $module): string
    {
        return implode('. ', [$module->name, $module->description, ...array_column($module->integrations, 'name')]);
    }
}
