<?php

namespace Modules\Solution\Enums;

enum Complexity: string
{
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
