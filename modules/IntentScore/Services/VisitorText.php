<?php

namespace Modules\IntentScore\Services;

/** Cleans texts that a visitor's browser may have made up. They still need escaping on a screen. */
class VisitorText
{
    /** Control characters, and marks that turn the writing direction so that a text looks like another one. */
    private const string HIDDEN = '/[\p{Cc}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u';

    public function clean(mixed $text, int $length): ?string
    {
        if (! is_string($text)) {
            return null;
        }

        $clean = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace(self::HIDDEN, ' ', $text)));

        return $clean === '' ? null : trim(mb_substr($clean, 0, $length));
    }

    public function phone(mixed $number): ?string
    {
        $digits = is_string($number) ? (string) preg_replace('/[^0-9+]/', '', $number) : '';

        return $digits === '' ? null : substr($digits, 0, 20);
    }
}
