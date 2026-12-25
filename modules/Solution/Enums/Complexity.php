<?php

namespace Modules\Solution\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum Complexity: string implements HasLabel
{
    use LabelFromValue;

    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case VeryHigh = 'very_high';

    public function factor(): PricingKey
    {
        return match ($this) {
            self::Low => PricingKey::ComplexityLow,
            self::Medium => PricingKey::ComplexityMedium,
            self::High => PricingKey::ComplexityHigh,
            self::VeryHigh => PricingKey::ComplexityVeryHigh,
        };
    }
}
