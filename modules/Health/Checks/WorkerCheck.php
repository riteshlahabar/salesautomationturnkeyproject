<?php

namespace Modules\Health\Checks;

use Modules\Health\Contracts\HealthCheck;
use Modules\Health\Data\HealthResult;
use Modules\Health\Services\WorkerPulse;

class WorkerCheck implements HealthCheck
{
    public function __construct(private readonly WorkerPulse $pulse) {}

    public function name(): string
    {
        return 'worker';
    }

    public function run(): HealthResult
    {
        return $this->pulse->isAlive() ? new HealthResult(true, 'runs') : new HealthResult(false, 'gives no sign');
    }
}
