<?php

namespace Modules\Demo\Design;

use Modules\Shared\Support\Colour;

/**
 * Works out every colour that depends on the brand. Text always has a contrast of at least 4.5 on what is behind it,
 * however light or dark the brand is. "on-x" is the text on "x".
 */
class Palette
{
    private const TEXT = 4.5;

    /** For borders and other things that are not text. */
    private const SHAPE = 3.0;

    /** @return array<string, string> Name of the CSS variable => hex value */
    public static function of(Colour $brand, Colour $accent): array
    {
        $white = Colour::parse('#ffffff');
        $page = $white->mix($brand, 3);
        $tint = $white->mix($brand, 10);
        // The dark bar and panel come from the darker of the two, with a stripe in the other.
        [$dark, $light] = $brand->contrast($white) >= $accent->contrast($white) ? [$brand, $accent] : [$accent, $brand];
        $deep = self::darken($dark->mix(Colour::parse('#101820'), 45), $white, 9);

        return array_map(fn (Colour $colour): string => $colour->hex(), [
            'brand' => $brand,
            'on-brand' => self::textOn($brand),
            // The brand as text or thin line on white, on the page and on the tint. The tint is the darkest of them.
            'brand-text' => self::darken($brand, $tint, self::TEXT),
            'brand-line' => self::darken($brand, $tint, self::SHAPE),
            'page' => $page,
            'tint' => $tint,
            'deep' => $deep,
            'on-deep' => $white,
            'stripe' => $light,
            'accent' => $accent,
            'on-accent' => self::textOn($accent),
        ]);
    }

    private static function textOn(Colour $background): Colour
    {
        foreach (['#ffffff', '#16202a'] as $text) {
            if (Colour::parse($text)->contrast($background) >= self::TEXT) {
                return Colour::parse($text);
            }
        }

        // Where white and nearly black both fail, black always passes.
        return Colour::parse('#000000');
    }

    private static function darken(Colour $colour, Colour $background, float $contrast): Colour
    {
        $black = Colour::parse('#000000');

        for ($percent = 0; $percent < 100; $percent += 4) {
            $darker = $colour->mix($black, $percent);

            if ($darker->contrast($background) >= $contrast) {
                return $darker;
            }
        }

        return $black;
    }
}
