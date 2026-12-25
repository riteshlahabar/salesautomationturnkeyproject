<?php

namespace Modules\Dashboard\Support;

use Illuminate\Support\Collection;
use Modules\Dashboard\Data\Count;

/** Adds up numbers with the same name for a list of bars: largest first, and one line for all that do not fit. */
final class TopCounts
{
    private const int SHOWN = 7;

    /**
     * People type names by hand, so "dairy" and "Dairy" are one line, with the spelling that came first.
     *
     * @param  iterable<array{string|null, int}>  $rows  Name and number
     * @return list<Count>
     */
    public static function of(iterable $rows, string $withoutName): array
    {
        $names = [];
        $totals = [];

        foreach ($rows as [$name, $number]) {
            $name ??= $withoutName;
            $key = mb_strtolower($name);
            $names[$key] ??= $name;
            $totals[$key] = ($totals[$key] ?? 0) + $number;
        }

        arsort($totals);
        $counts = new Collection(array_map(fn (int|string $key): Count => new Count($names[$key], $totals[$key]), array_keys($totals)));

        // One more line is no longer than a line for the rest.
        if ($counts->count() <= self::SHOWN + 1) {
            return $counts->all();
        }

        $rest = $counts->slice(self::SHOWN);

        return [...$counts->take(self::SHOWN)->all(), new Count("{$rest->count()} others together", $rest->sum('number'))];
    }
}
