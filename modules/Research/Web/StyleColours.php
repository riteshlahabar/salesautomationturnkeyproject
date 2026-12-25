<?php

namespace Modules\Research\Web;

use Modules\Shared\Support\Colour;

/** Finds the main colours in styles. The styles are untrusted: only strict hex and rgb values come out. */
class StyleColours
{
    private const MOST = 5;

    /** Less than this is grey, black or white, which says nothing about a brand. */
    private const LEAST_STRENGTH = 30;

    /** Closer than this looks like the same colour. */
    private const LEAST_DISTANCE = 60;

    private const COMMENT = '~/\*[^*]*+\*++(?:[^/*][^*]*+\*++)*+/~';

    private const RULE = '/(?:\A|(?<=[{};]))([^{};]*+)\{([^{}]*+)\}/';

    private const DECLARATION = '/(?<![\w-])(--[\w-]{1,80}|background(?:-color|-image)?|color|fill|border(?:-[a-z]+)*)\s*:\s*([^;]{1,300})/i';

    private const VALUE = '/(?<![\w&-])(?:#(?:[0-9a-f]{6}|[0-9a-f]{3})(?![0-9a-f])|rgb\([\d\s,]{5,20}\))/i';

    /** Messages, other companies and the ready palette of WordPress, not the brand. */
    private const OTHERS = '/error|invalid|danger|warning|success|alert|whats-?app|facebook|twitter|instagram|linkedin|youtube|pinterest|social|vivid|luminous|pale-pink|cyan|has-[\w-]+-color/i';

    private const MAIN_PARTS = '/header|nav|menu|btn|button|footer|hero|banner|brand/i';

    private const MAIN_NAMES = '/primary|brand|theme|main|accent|secondary/i';

    /** Default colours of Bootstrap: they come with the kit and nobody chose them. */
    private const DEFAULTS = [
        '#007bff', '#0069d9', '#0062cc', '#0d6efd', '#0b5ed7', '#0a58ca', '#28a745', '#198754', '#dc3545', '#ffc107',
        '#17a2b8', '#0dcaf0', '#6610f2', '#6f42c1', '#e83e8c', '#d63384', '#fd7e14', '#20c997', '#337ab7', '#0000ee',
    ];

    /** @return list<string> Hex values, the most used first */
    public function find(string $themeColour, string $css): array
    {
        $weights = [];
        $theme = Colour::parse($themeColour);

        if ($theme !== null) {
            $weights[$theme->hex()] = 60;
        }

        $css = (string) preg_replace(self::COMMENT, '', $css);
        preg_match_all(self::RULE, $css, $rules, PREG_SET_ORDER);

        foreach ($rules as [, $selector, $body]) {
            if (preg_match(self::OTHERS, $selector) === 1) {
                continue;
            }

            foreach ($this->declared($selector, $body) as [$colour, $weight]) {
                $weights[$colour] = ($weights[$colour] ?? 0) + $weight;
            }
        }

        arsort($weights);

        return $this->different(array_keys($weights));
    }

    /** @return list<array{string, int}> Each colour with how much it counts */
    private function declared(string $selector, string $body): array
    {
        $found = [];
        preg_match_all(self::DECLARATION, $body, $declarations, PREG_SET_ORDER);

        foreach ($declarations as [, $name, $value]) {
            if (preg_match(self::OTHERS, $name) === 1 || preg_match_all(self::VALUE, $value, $values) === false) {
                continue;
            }

            foreach ($values[0] ?? [] as $text) {
                $colour = Colour::parse($text)?->hex();

                if ($colour !== null) {
                    $found[] = [$colour, $this->weight(strtolower($name), $selector)];
                }
            }
        }

        return $found;
    }

    private function weight(string $name, string $selector): int
    {
        if (str_starts_with($name, '--')) {
            return preg_match(self::MAIN_NAMES, $name) === 1 ? 15 : 1;
        }

        $isMainPart = preg_match(self::MAIN_PARTS, $selector) === 1;

        return str_starts_with($name, 'background') ? ($isMainPart ? 6 : 2) : ($isMainPart ? 2 : 1);
    }

    /**
     * @param  list<string>  $colours
     * @return list<string>
     */
    private function different(array $colours): array
    {
        $picked = [];

        foreach ($colours as $hex) {
            $colour = Colour::parse($hex);
            $isNew = array_filter($picked, fn (Colour $other): bool => $other->distance($colour) < self::LEAST_DISTANCE) === [];

            if ($isNew && $colour->strength() >= self::LEAST_STRENGTH && ! in_array($hex, self::DEFAULTS, true)) {
                $picked[] = $colour;
            }
        }

        return array_map(fn (Colour $colour): string => $colour->hex(), array_slice($picked, 0, self::MOST));
    }
}
