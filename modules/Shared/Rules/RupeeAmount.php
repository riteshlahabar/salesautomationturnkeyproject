<?php

namespace Modules\Shared\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Shared\Support\Money;

class RupeeAmount implements ValidationRule
{
    public function __construct(private readonly bool $canBeZero = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $text = is_int($value) ? (string) $value : $value;

        if (! is_string($text) || ! Money::isValid($text)) {
            $fail('The :attribute must be an amount in rupees, like 50000 or 1,50,000.');

            return;
        }

        $paise = Money::toPaise($text);

        if ($paise < 1 && ! $this->canBeZero) {
            $fail('The :attribute must be more than zero.');
        } elseif ($paise > Money::MAX_PAISE) {
            $fail('The :attribute is too large.');
        }
    }
}
