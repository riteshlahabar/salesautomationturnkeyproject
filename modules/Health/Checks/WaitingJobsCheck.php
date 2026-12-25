<?php

namespace Modules\Health\Checks;

use Modules\Health\Contracts\HealthCheck;
use Modules\Health\Data\HealthResult;
use Modules\Health\Repositories\QueueRepository;

class WaitingJobsCheck implements HealthCheck
{
    public function __construct(private readonly QueueRepository $queue) {}

    public function name(): string
    {
        return 'queue';
    }

    public function run(): HealthResult
    {
        $now = now()->getTimestamp();
        $since = $this->queue->oldestWaitingSince($now);

        if ($since === null) {
            return new HealthResult(true, 'no job is waiting');
        }

        $minutes = intdiv($now - $since, 60);

        return new HealthResult($minutes <= config('health.longest_wait_minutes'), "oldest job waits {$minutes} minutes");
    }
}
