<?php

namespace Modules\Solution\Enums;

/** How much the business can gain, from the "business potential" points of the research score. */
enum ImpactLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public static function fromPoints(int $points): self
    {
        return match (true) {
            $points >= 70 => self::High,
            $points >= 40 => self::Medium,
            default => self::Low,
        };
    }

    public function factor(): PricingKey
    {
        return match ($this) {
            self::Low => PricingKey::ImpactLow,
            self::Medium => PricingKey::ImpactMedium,
            self::High => PricingKey::ImpactHigh,
        };
    }
}
