<?php

namespace Modules\Demo\Contracts;

use Modules\Demo\Data\DemoSpec;

/** Implemented by the Solution module. */
interface DemoSpecSource
{
    public function forSolution(int $solutionId): DemoSpec;
}
