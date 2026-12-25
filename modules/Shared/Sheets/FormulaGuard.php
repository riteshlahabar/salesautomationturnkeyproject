<?php

namespace Modules\Shared\Sheets;

/**
 * Stops Excel from running exported text as a formula. Import removes the same quote again.
 */
final class FormulaGuard
{
    private const string RISKY = "'*[=+\\-@\\t\\r\\n]";

    public static function protect(string $text): string
    {
        return preg_match('/^'.self::RISKY.'/', $text) === 1 ? "'".$text : $text;
    }

    public static function restore(string $text): string
    {
        return preg_match("/^'".self::RISKY.'/', $text) === 1 ? substr($text, 1) : $text;
    }
}
