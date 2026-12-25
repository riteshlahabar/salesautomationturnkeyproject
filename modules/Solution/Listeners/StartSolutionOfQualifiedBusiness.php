<?php

namespace Modules\Solution\Listeners;

use Modules\Research\Events\OpportunityQualified;
use Modules\Solution\Actions\StartSolution;

class StartSolutionOfQualifiedBusiness
{
    public function __construct(private readonly StartSolution $startSolution) {}

    public function handle(OpportunityQualified $event): void
    {
        $this->startSolution->handle($event->businessId);
    }
}
