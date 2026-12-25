<?php

namespace Modules\Shared\Support;

/** One plain colour. It can only be made from a strict hex or rgb value, so it is safe to print in a style. */
final readonly class Colour
{
    private function __construct(public int $red, public int $green, public int $blue) {}

    /** "#abc", "#aabbcc", "rgb(1, 2, 3)" or "rgb(1 2 3)"; anything else gives null. */
    public static function parse(string $text): ?self
    {
        $text = strtolower(trim($text));

        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/D', $text, $match) === 1) {
            $parts = strlen($match[1]) === 3 ? array_map(fn (string $sign): string => $sign.$sign, str_split($match[1])) : str_split($match[1], 2);

            return new self(...array_map(fn (string $part): int => (int) hexdec($part), $parts));
        }

        if (preg_match('/^rgb\(\s*(\d{1,3})(?:\s*,\s*(\d{1,3})\s*,\s*|\s+(\d{1,3})\s+)(\d{1,3})\s*\)$/D', $text, $match) === 1) {
            $parts = [(int) $match[1], (int) ($match[2] !== '' ? $match[2] : $match[3]), (int) $match[4]];

            return max($parts) <= 255 ? new self(...$parts) : null;
        }

        return null;
    }

    public function hex(): string
    {
        return sprintf('#%02x%02x%02x', $this->red, $this->green, $this->blue);
    }

    /** @param  int  $percent  How much of the other colour goes in */
    public function mix(self $other, int $percent): self
    {
        $part = fn (int $own, int $added): int => (int) round(($own * (100 - $percent) + $added * $percent) / 100);

        return new self($part($this->red, $other->red), $part($this->green, $other->green), $part($this->blue, $other->blue));
    }

    /** How well two colours can be told apart, from 1 to 21 (WCAG 2). Text needs 4.5. */
    public function contrast(self $other): float
    {
        $lights = [$this->luminance(), $other->luminance()];

        return (max($lights) + 0.05) / (min($lights) + 0.05);
    }

    /** 0 is grey, black or white; 255 is a full colour. */
    public function strength(): int
    {
        return max($this->red, $this->green, $this->blue) - min($this->red, $this->green, $this->blue);
    }

    /** Between 0 for the same and 441 for black and white. */
    public function distance(self $other): float
    {
        return sqrt(($this->red - $other->red) ** 2 + ($this->green - $other->green) ** 2 + ($this->blue - $other->blue) ** 2);
    }

    private function luminance(): float
    {
        $light = array_map(function (int $part): float {
            $part /= 255;

            return $part <= 0.04045 ? $part / 12.92 : (($part + 0.055) / 1.055) ** 2.4;
        }, [$this->red, $this->green, $this->blue]);

        return 0.2126 * $light[0] + 0.7152 * $light[1] + 0.0722 * $light[2];
    }
}
