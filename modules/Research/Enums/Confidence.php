<?php

namespace Modules\Research\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum Confidence: string implements HasLabel
{
    use LabelFromValue;

    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public static function fromPoints(int $points): self
    {
        return match (true) {
            $points >= 70 => self::High,
            $points >= 40 => self::Medium,
            default => self::Low,
        };
    }
}
