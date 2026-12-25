<?php

namespace Modules\Dashboard\Enums;

use Carbon\CarbonImmutable;
use Modules\Shared\Support\DisplayTime;

/** Days begin at midnight in India. Today counts as one of the 7 or 30 days. */
enum DashboardPeriod: string
{
    case Today = 'today';
    case SevenDays = '7-days';
    case ThirtyDays = '30-days';
    case ThisMonth = 'this-month';

    public function label(): string
    {
        return match ($this) {
            self::Today => 'Today',
            self::SevenDays => '7 days',
            self::ThirtyDays => '30 days',
            self::ThisMonth => 'This month',
        };
    }

    /** In UTC, as the database stores it. */
    public function start(): CarbonImmutable
    {
        $today = self::startOfToday();

        $from = match ($this) {
            self::Today => $today,
            self::SevenDays => $today->subDays(6),
            self::ThirtyDays => $today->subDays(29),
            self::ThisMonth => $today->startOfMonth(),
        };

        return $from->utc();
    }

    public static function yesterday(): CarbonImmutable
    {
        return self::startOfToday()->subDay()->utc();
    }

    public static function startOfToday(): CarbonImmutable
    {
        return CarbonImmutable::now(DisplayTime::TIMEZONE)->startOfDay();
    }
}
