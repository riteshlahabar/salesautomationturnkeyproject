<?php

namespace Modules\Health\Checks;

use Modules\Health\Contracts\HealthCheck;
use Modules\Health\Data\HealthResult;
use Modules\Health\Repositories\QueueRepository;

/** Only new failures count: an old one that was put right on a screen stays in the list. */
class FailedJobsCheck implements HealthCheck
{
    public function __construct(private readonly QueueRepository $queue) {}

    public function name(): string
    {
        return 'failed';
    }

    public function run(): HealthResult
    {
        $new = $this->queue->failed(now()->subDay());

        return new HealthResult($new === 0, "{$new} failed jobs in 24 hours, {$this->queue->failed()} in all");
    }
}
