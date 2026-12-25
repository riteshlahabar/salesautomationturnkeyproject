<?php

namespace Modules\Research\Listeners;

use Modules\Leads\Events\BusinessAdded;
use Modules\Research\Actions\StartResearch;

class StartResearchOfNewBusiness
{
    public function __construct(private readonly StartResearch $startResearch) {}

    public function handle(BusinessAdded $event): void
    {
        $this->startResearch->handle($event->businessId);
    }
}
