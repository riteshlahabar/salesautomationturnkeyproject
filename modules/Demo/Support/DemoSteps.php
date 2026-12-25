<?php

namespace Modules\Demo\Support;

use Modules\Demo\Repositories\DemoRepository;
use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Leads\Enums\BusinessStatus;

class DemoSteps implements BusinessStepSource
{
    public function __construct(private readonly DemoRepository $demos) {}

    public function businessesAt(BusinessStatus $status): array
    {
        return $status === BusinessStatus::DemoReady ? $this->demos->businessesWithPublishableOne() : [];
    }
}
