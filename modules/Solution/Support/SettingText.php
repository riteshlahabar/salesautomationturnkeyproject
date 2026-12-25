<?php

namespace Modules\Solution\Support;

use Modules\Shared\Support\Money;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Enums\PricingUnit;

/** A cost setting as it is typed: rupees or a whole percent. */
final class SettingText
{
    public static function from(PricingKey $key, int $value): string
    {
        return $key->unit() === PricingUnit::Paise ? Money::grouped($value) : (string) $value;
    }

    /** Null when it is not an amount or a whole number. */
    public static function read(PricingKey $key, string $text): ?int
    {
        if ($key->unit() === PricingUnit::Paise) {
            return Money::isValid($text) ? Money::toPaise($text) : null;
        }

        $number = filter_var($text, FILTER_VALIDATE_INT);

        return $number === false ? null : $number;
    }
}
