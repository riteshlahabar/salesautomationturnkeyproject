<?php

namespace Modules\Leads\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Leads\Support\WebsiteAddress;

class WebsiteLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || WebsiteAddress::normalise($value) === null) {
            $fail('Enter a website address such as www.example.com.');
        }
    }
}
