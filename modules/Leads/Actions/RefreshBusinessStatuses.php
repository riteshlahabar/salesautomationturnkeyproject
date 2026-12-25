<?php

namespace Modules\Leads\Actions;

use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Leads\Enums\BusinessStatus;

/**
 * Works out the status of existing businesses from what the other modules have saved. Safe to repeat.
 */
class RefreshBusinessStatuses
{
    /**
     * @param  iterable<BusinessStepSource>  $sources  registered by other modules
     */
    public function __construct(
        private readonly ReportBusinessStep $report,
        private readonly iterable $sources,
    ) {}

    /**
     * @return int how many businesses have a new status
     */
    public function handle(): int
    {
        $changed = 0;

        foreach ($this->furthestSteps() as $businessId => $status) {
            $changed += $this->report->handle($businessId, $status) ? 1 : 0;
        }

        return $changed;
    }

    /**
     * @return array<int, BusinessStatus> by business id
     */
    private function furthestSteps(): array
    {
        $steps = [];

        foreach (BusinessStatus::cases() as $status) {
            foreach ($this->sources as $source) {
                foreach ($source->businessesAt($status) as $businessId) {
                    $steps[$businessId] = $status;
                }
            }
        }

        return $steps;
    }
}
