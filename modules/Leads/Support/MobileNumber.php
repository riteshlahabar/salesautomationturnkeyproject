<?php

namespace Modules\Leads\Support;

/**
 * Indian mobile numbers are stored as 10 digits, without +91 or 0.
 */
final class MobileNumber
{
    public static function normalise(string $value): ?string
    {
        // Invisible marks copied from phone books, and the ".0" Excel adds to numbers.
        $value = trim((string) preg_replace(['/\p{Cf}+/u', '/\.0+$/'], '', $value));

        // Anything else, such as "9.8E+9" or two numbers in one cell, must not be guessed.
        if (preg_match('/^\+?[\d\s().\-]+$/u', $value) !== 1) {
            return null;
        }

        $digits = (string) preg_replace('/\D/', '', $value);
        $pattern = str_starts_with($value, '+')
            ? '/^910?([6-9]\d{9})$/'
            : '/^(?:0{0,2}91)?0?([6-9]\d{9})$/';

        return preg_match($pattern, $digits, $found) === 1 ? $found[1] : null;
    }
}
