<?php

namespace Modules\Dashboard\Enums;

enum AlertKind: string
{
    case MeetingBooked = 'meeting_booked';
    case HighInterest = 'high_interest';

    public function label(): string
    {
        return match ($this) {
            self::MeetingBooked => 'Meeting booked',
            self::HighInterest => 'High interest',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::MeetingBooked => 'success',
            self::HighInterest => 'warning',
        };
    }
}
