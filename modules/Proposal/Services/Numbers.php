<?php

namespace Modules\Proposal\Services;

/** Finds figures that nobody gave us. "1,200" and "1200" are the same number. */
class Numbers
{
    /** @param  array<array-key, string|null>  $sources  Texts that may be repeated */
    public static function firstUnknown(string $text, array $sources): ?string
    {
        $known = self::in(implode(' ', array_filter($sources, filled(...))));

        foreach (self::in($text) as $number) {
            if (! in_array($number, $known, true)) {
                return $number;
            }
        }

        return null;
    }

    /** @return list<string> */
    private static function in(string $text): array
    {
        preg_match_all('/\d+(?:[.,]\d+)*/', $text, $matches);

        return array_map(fn (string $number): string => str_replace(',', '', $number), $matches[0]);
    }
}
