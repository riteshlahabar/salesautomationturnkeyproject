<?php

namespace Modules\Health\Repositories;

use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/** Reads the tables of Laravel's own database queue. */
class QueueRepository
{
    /** Unix time since when the oldest job could have been started. Jobs that wait for a later try do not count. */
    public function oldestWaitingSince(int $now): ?int
    {
        return DB::table('jobs')->whereNull('reserved_at')->where('available_at', '<=', $now)->min('available_at');
    }

    public function failed(?DateTimeInterface $since = null): int
    {
        return DB::table('failed_jobs')->when($since, fn ($jobs) => $jobs->where('failed_at', '>=', $since))->count();
    }
}
