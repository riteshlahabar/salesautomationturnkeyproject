<?php

namespace Modules\Demo\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** The solution has a demo that may be sent to the client. It can be sent again, so listeners must allow repeats. */
final readonly class DemoReady implements ShouldDispatchAfterCommit
{
    public function __construct(public int $solutionId) {}
}
