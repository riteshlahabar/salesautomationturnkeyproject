<?php

namespace Modules\Demo\Content;

use Illuminate\Support\Str;

/** Text from the AI as one tidy line, without signs that no page can hold. */
class Text
{
    public const TITLE = 80;

    public const SENTENCE = 400;

    public static function line(string $text, int $limit = self::TITLE): string
    {
        $clean = preg_replace(['/[\p{Cc}\p{Zl}\p{Zp}]+/u', '/[\p{Cf}\p{Co}\p{Cn}\p{Cs}]+/u', '/\s+/u'], [' ', '', ' '], mb_scrub($text, 'UTF-8'));

        return Str::limit(trim((string) $clean), $limit);
    }

    public static function same(string $one, string $other): bool
    {
        return mb_strtolower(trim($one)) === mb_strtolower(trim($other));
    }
}
