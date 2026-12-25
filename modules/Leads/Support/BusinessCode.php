<?php

namespace Modules\Leads\Support;

/**
 * The business ID that people see, such as TB-000123. It is made from the database id, which is never
 * given twice, so it is unique and never changes.
 */
final class BusinessCode
{
    private const string PREFIX = 'TB-';

    public static function from(int $id): string
    {
        return self::PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * The database id when the text is a business ID, also written like "tb 123". At most 18 digits fit in the database.
     */
    public static function idIn(string $text): ?int
    {
        return preg_match('/^TB[\s-]*0*(\d{1,18})$/i', trim($text), $found) === 1 ? (int) $found[1] : null;
    }
}
