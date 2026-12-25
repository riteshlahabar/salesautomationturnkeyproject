<?php

namespace Tests\Unit\Shared;

use Modules\Shared\Support\Colour;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ColourTest extends TestCase
{
    #[DataProvider('values')]
    public function test_only_strict_values_are_taken(string $text, ?string $hex): void
    {
        $this->assertSame($hex, Colour::parse($text)?->hex());
    }

    /** @return list<array{string, string|null}> */
    public static function values(): array
    {
        return [
            ['#ABC', '#aabbcc'], [' #0f766e ', '#0f766e'], ['rgb(1, 2, 255)', '#0102ff'], ['RGB(1 2 3)', '#010203'],
            ['', null], ['#abcd', null], ['#0f766e80', null], ['#ggg', null], ['0f766e', null], ['red', null],
            ['rgb(1,2,256)', null], ['rgb(1,2)', null], ['rgb(1%,2%,3%)', null], ['rgba(1,2,3,0.5)', null], ['hsl(1 2% 3%)', null],
            ['#fff;}body{background:url(//evil.example)', null], ["#fff\n}", null], ['expression(alert(1))', null], ['var(--x)', null],
        ];
    }

    public function test_contrast_is_that_of_the_web_guidelines(): void
    {
        $white = Colour::parse('#fff');

        $this->assertEqualsWithDelta(21, $white->contrast(Colour::parse('#000')), 0.001);
        $this->assertEqualsWithDelta(4.54, Colour::parse('#767676')->contrast($white), 0.01);
        $this->assertSame(1.0, $white->contrast($white));
    }
}
