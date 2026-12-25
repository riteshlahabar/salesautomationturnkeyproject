<?php

namespace Modules\Audit\Services;

use Modules\Audit\Exceptions\WrongRetentionPeriod;

class RetentionPeriods
{
    /**
     * @return array<string, int> Days by kind of record; a kind that is kept for ever is left out
     *
     * @throws WrongRetentionPeriod
     */
    public function days(): array
    {
        $days = array_filter(config('retention.days'), fn (mixed $value): bool => $value !== null && $value !== '');

        foreach ($days as $name => $value) {
            if (is_bool($value) || preg_match('/\A[1-9]\d{0,4}\z/', (string) $value) !== 1) {
                throw new WrongRetentionPeriod("The retention period \"{$name}\" in .env must be a whole number of days from 1 to 99999, or empty to keep everything.");
            }
        }

        return array_map(intval(...), $days);
    }
}
