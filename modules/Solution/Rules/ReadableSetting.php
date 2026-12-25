<?php

namespace Modules\Solution\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Enums\PricingUnit;
use Modules\Solution\Support\SettingText;

/** Only whether it can be read. The allowed range is in PricingRules. */
class ReadableSetting implements ValidationRule
{
    public function __construct(private readonly PricingKey $key) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_scalar($value) && SettingText::read($this->key, (string) $value) !== null) {
            return;
        }

        $fail($this->key->unit() === PricingUnit::Paise
            ? 'Write an amount in rupees, like 400 or 1,200.'
            : 'Write a whole number, like 40.');
    }
}
