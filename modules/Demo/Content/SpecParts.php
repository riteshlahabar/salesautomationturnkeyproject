<?php

namespace Modules\Demo\Content;

use Modules\Demo\Data\DemoSpec;

/** Short names for the parts of a demo, the same for the AI, the page and the test report. */
class SpecParts
{
    /** The first page, with the welcome text. */
    public const START = 'start';

    /** @return array<string, array{name: string, purpose: string, elements: list<string>}> S1, S2, ... */
    public static function screens(DemoSpec $spec): array
    {
        return self::named('S', $spec->screens);
    }

    /** @return array<string, array{name: string, steps: list<string>}> W1, W2, ... */
    public static function workflows(DemoSpec $spec): array
    {
        return self::named('W', $spec->workflows);
    }

    /** @return array<string, string> F1, F2, ... */
    public static function features(DemoSpec $spec): array
    {
        return self::named('F', $spec->simulated);
    }

    /** @return list<string> Everything the AI writes and can repair */
    public static function all(DemoSpec $spec): array
    {
        return [
            self::START,
            ...array_keys(self::screens($spec)),
            ...array_keys(self::workflows($spec)),
            ...array_keys(self::features($spec)),
        ];
    }

    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return array<string, T>
     */
    private static function named(string $letter, array $items): array
    {
        $named = [];

        foreach (array_values($items) as $index => $item) {
            $named[$letter.($index + 1)] = $item;
        }

        return $named;
    }
}
