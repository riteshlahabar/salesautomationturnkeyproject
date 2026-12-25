<?php

namespace Modules\Shared\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Times are stored in UTC and shown in Indian time.
 */
final class DisplayTime
{
    public const string TIMEZONE = 'Asia/Kolkata';

    public const string DATE_TIME = 'd/m/Y h:i A';

    public static function format(?DateTimeInterface $time): string
    {
        return $time === null ? '' : Carbon::instance($time)->setTimezone(self::TIMEZONE)->format(self::DATE_TIME);
    }
}
