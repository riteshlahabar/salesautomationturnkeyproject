<?php

namespace Modules\Shared\Sheets;

final class YesNo
{
    public static function text(bool $value): string
    {
        return $value ? 'Yes' : 'No';
    }

    /** Unknown text is returned as it is, so the "boolean" rule can refuse it. */
    public static function parse(string $text): bool|string
    {
        return match (mb_strtolower($text)) {
            'yes', 'y', '1', 'true', 'active' => true,
            'no', 'n', '0', 'false', 'inactive' => false,
            default => $text,
        };
    }
}
