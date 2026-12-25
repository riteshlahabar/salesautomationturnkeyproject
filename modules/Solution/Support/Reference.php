<?php

namespace Modules\Solution\Support;

/** Ids as the AI sees them: S = service, K = component, P = minimum price, O = opportunity. */
final class Reference
{
    public static function make(string $prefix, int $id): string
    {
        return $prefix.$id;
    }

    /** Null when it is empty or not an id of this kind. */
    public static function read(string $prefix, string $reference): ?int
    {
        return preg_match('/^\s*'.preg_quote($prefix, '/').'(\d{1,18})\s*$/i', $reference, $match) === 1 ? (int) $match[1] : null;
    }

    /**
     * @param  list<string>  $references
     * @return list<int>
     */
    public static function readAll(string $prefix, array $references): array
    {
        $ids = array_map(fn (string $reference): ?int => self::read($prefix, $reference), $references);

        return array_values(array_unique(array_filter($ids, is_int(...))));
    }
}
