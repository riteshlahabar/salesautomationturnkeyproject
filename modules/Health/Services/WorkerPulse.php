<?php

namespace Modules\Health\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\Looping;
use Illuminate\Queue\Events\WorkerStopping;

/**
 * The queue worker saves until when it counts as alive: a minute ahead while it looks for work, and the
 * whole time limit of a job while it works on it, because it cannot give a sign in between. A worker that stops in the normal way says so.
 */
class WorkerPulse
{
    private const string KEY = 'health:worker-alive-until';

    private const int SECONDS_BETWEEN_SIGNS = 15;

    private const int GRACE_SECONDS = 60;

    private const int USUAL_JOB_TIMEOUT = 60;

    private int $nextSignAt = 0;

    public function __construct(private readonly Cache $cache) {}

    public function looking(Looping $event): void
    {
        $now = now()->getTimestamp();

        if ($now >= $this->nextSignAt) {
            $this->aliveUntil($now + self::GRACE_SECONDS);
            $this->nextSignAt = $now + self::SECONDS_BETWEEN_SIGNS;
        }
    }

    public function working(JobProcessing $event): void
    {
        if ($event->connectionName === 'sync') {
            return;
        }

        $this->aliveUntil(now()->getTimestamp() + ($event->job->timeout() ?? self::USUAL_JOB_TIMEOUT) + self::GRACE_SECONDS);
        $this->nextSignAt = 0;
    }

    public function stopping(WorkerStopping $event): void
    {
        $this->aliveUntil(0);
    }

    public function isAlive(): bool
    {
        return (int) $this->cache->get(self::KEY) >= now()->getTimestamp();
    }

    /** A sign that cannot be saved must not stop the worker. */
    private function aliveUntil(int $time): void
    {
        rescue(fn () => $this->cache->forever(self::KEY, $time), report: false);
    }
}
