<?php

namespace Modules\Solution\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** The solution and its price are saved. It can be sent again for the same solution, so listeners must allow repeats. */
final readonly class SolutionReady implements ShouldDispatchAfterCommit
{
    public function __construct(public int $solutionId) {}
}
