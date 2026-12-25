<?php

namespace Modules\Leads\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Leads\Support\MobileNumber;

class IndianMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_scalar($value) || MobileNumber::normalise((string) $value) === null) {
            $fail('Enter one 10-digit Indian mobile number, starting with 6, 7, 8 or 9.');
        }
    }
}
