<?php

namespace Tests\Unit\Demo;

use Modules\Demo\Design\Palette;
use Modules\Demo\Design\Trade;
use Modules\Shared\Support\Colour;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PaletteTest extends TestCase
{
    /** Text and what is behind it, wherever the styles use a brand colour. A name without a sign is a variable. */
    private const TEXTS = [
        ['on-brand', 'brand'], ['brand', 'on-brand'], ['on-accent', 'accent'], ['on-deep', 'deep'],
        ['brand-text', '#ffffff'], ['brand-text', 'tint'], ['brand-text', 'page'],
        ['#1f2933', 'tint'], ['#1f2933', 'page'], ['#46525e', 'tint'], ['#52606d', 'page'], ['#52606d', '#ffffff'],
    ];

    public function test_every_text_can_be_read_on_every_colour(): void
    {
        $steps = [0, 51, 102, 119, 153, 204, 255];

        foreach ($steps as $red) {
            foreach ($steps as $green) {
                foreach ($steps as $blue) {
                    $this->assertReadable(Colour::parse("rgb({$red},{$green},{$blue})"), Colour::parse("rgb({$blue},{$red},{$green})"));
                }
            }
        }
    }

    public function test_the_colours_for_each_trade_can_be_read_and_are_used_as_they_are(): void
    {
        foreach (Trade::cases() as $trade) {
            foreach ($trade->colours() as [$brand, $accent]) {
                $colours = $this->assertReadable(Colour::parse($brand), Colour::parse($accent));
                $this->assertSame([$brand, $accent], [$colours['brand'], $colours['accent']]);
                $this->assertSame('#ffffff', $colours['on-brand']);
            }
        }
    }

    /** @return array<string, string> */
    private function assertReadable(Colour $brand, Colour $accent): array
    {
        $colours = Palette::of($brand, $accent);
        $colour = fn (string $name): Colour => Colour::parse($colours[$name] ?? $name);

        foreach (self::TEXTS as [$text, $behind]) {
            $this->assertGreaterThanOrEqual(4.5, $colour($text)->contrast($colour($behind)), "{$text} on {$behind} for {$brand->hex()}");
        }

        foreach (['tint', 'page', '#ffffff'] as $behind) {
            $this->assertGreaterThanOrEqual(3, $colour('brand-line')->contrast($colour($behind)));
        }

        return $colours;
    }

    #[DataProvider('types')]
    public function test_the_trade_is_found_in_the_type_of_business(?string $type, Trade $trade): void
    {
        $this->assertSame($trade, Trade::of($type));
    }

    /** @return list<array{string|null, Trade}> */
    public static function types(): array
    {
        return [
            ['Dairy', Trade::Food], ['Dental Clinic', Trade::Health], ['Coaching classes', Trade::Education], ['Classic cars', Trade::Transport],
            ['Steel fabrication', Trade::Factory], ['Automation', Trade::General], ['Real Estate', Trade::Building], ['Electronics', Trade::Shop],
            ['Teak furniture', Trade::Building], ['Hotel', Trade::Hospitality], ['Beauty Parlour', Trade::Beauty], ['CA / Tax consultant', Trade::Professional],
            ['Water tanker', Trade::Transport], ['', Trade::General], [null, Trade::General], ['कपड़े', Trade::General],
        ];
    }
}
