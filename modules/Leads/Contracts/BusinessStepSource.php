<?php

namespace Modules\Leads\Contracts;

use Modules\Leads\Enums\BusinessStatus;

/**
 * Lets `leads:refresh-status` ask another module how far businesses already are. A module that reports its
 * steps with ReportBusinessStep registers one in its ServiceProvider:
 * $this->app->tag([ResearchSteps::class], BusinessStepSource::class);
 */
interface BusinessStepSource
{
    /**
     * @return list<int> ids of the businesses that ever reached this step; empty for a step of another module
     */
    public function businessesAt(BusinessStatus $status): array;
}
