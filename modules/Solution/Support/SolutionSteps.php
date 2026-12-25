<?php

namespace Modules\Solution\Support;

use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Solution\Repositories\SolutionRepository;

class SolutionSteps implements BusinessStepSource
{
    public function __construct(private readonly SolutionRepository $solutions) {}

    public function businessesAt(BusinessStatus $status): array
    {
        return $status === BusinessStatus::SolutionReady ? $this->solutions->businessesWithReadyOne() : [];
    }
}
