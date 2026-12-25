<?php

namespace Modules\Solution\Rules;

use Modules\Shared\Support\Money;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Enums\PricingUnit;

/** One set of rules for saving the cost settings and for using them. */
final class PricingRules
{
    /**
     * @param  array<string, mixed>  $values  All settings, by key
     * @return array<string, string> A message for each wrong setting, by key
     */
    public static function errors(array $values): array
    {
        $errors = [];

        foreach (PricingKey::cases() as $key) {
            [$lowest, $highest] = $key->range();
            $value = $values[$key->value] ?? null;

            if (! is_int($value) || $value < $lowest || $value > $highest) {
                $errors[$key->value] = "{$key->label()} must be from ".self::text($key, $lowest).' to '.self::text($key, $highest).'.';
            }
        }

        return $errors !== [] ? $errors : self::errorsTogether($values);
    }

    /**
     * @param  array<string, int>  $values
     * @return array<string, string>
     */
    private static function errorsTogether(array $values): array
    {
        $errors = [];

        if ($values[PricingKey::TargetDiscount->value] > $values[PricingKey::LargestDiscount->value]) {
            $errors[PricingKey::TargetDiscount->value] = 'The target close price cannot be below the largest discount.';
        }

        if (array_sum(array_map(fn (PricingKey $key): int => $values[$key->value], PricingKey::milestones())) !== 100) {
            $errors[PricingKey::MilestoneStart->value] = 'The payments must add up to 100%.';
        }

        return $errors;
    }

    private static function text(PricingKey $key, int $value): string
    {
        return $key->unit() === PricingUnit::Paise ? Money::format($value) : "{$value}%";
    }
}
