<?php

namespace Modules\Demo\Listeners;

use Modules\Demo\Actions\StartDemo;
use Modules\Solution\Events\SolutionReady;

class StartDemoOfReadySolution
{
    public function __construct(private readonly StartDemo $startDemo) {}

    public function handle(SolutionReady $event): void
    {
        $this->startDemo->handle($event->solutionId);
    }
}
