<?php

namespace Modules\Leads\Services;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Lets only one upload or form add businesses at a time, so that each one sees
 * what the other has saved. The unique indexes still guard anything that slips by;
 * the work is then done again and finds the other business.
 */
class BusinessWriteLock
{
    private const string NAME = 'leads:businesses';

    private const int HOLD_SECONDS = 60;

    private const int WAIT_SECONDS = 60;

    private const int TRIES = 3;

    /**
     * @template T
     *
     * @param  Closure(): T  $work  run inside a transaction, may run again
     * @return T
     *
     * @throws LockTimeoutException
     */
    public function run(Closure $work): mixed
    {
        return Cache::lock(self::NAME, self::HOLD_SECONDS)->block(self::WAIT_SECONDS, fn (): mixed => retry(
            self::TRIES,
            fn (): mixed => DB::transaction($work, self::TRIES),
            when: fn (\Throwable $error): bool => $error instanceof UniqueConstraintViolationException,
        ));
    }
}
