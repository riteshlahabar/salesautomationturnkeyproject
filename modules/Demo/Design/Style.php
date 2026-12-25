<?php

namespace Modules\Demo\Design;

/** The finished looks a demo can have. looks.css knows each setting by its class name. */
enum Style: string
{
    /** Menu on top, a big coloured welcome, round and airy. */
    case Storefront = 'storefront';

    /** Menu on top, headings like in a magazine, everything centred and straight. */
    case Studio = 'studio';

    /** Menu on the side, white and round, with much room. */
    case Care = 'care';

    /** Menu on a dark side panel, straight and compact. */
    case Office = 'office';

    /** Menu on top in a dark bar, straight and compact. */
    case Workshop = 'workshop';

    /** Without a side menu, more screens than this do not fit in one row. */
    public const MOST_ON_TOP = 5;

    /** @return array{menu: 'top'|'side', bar: 'solid'|'light'|'deep', corners: 'round'|'square', spacing: 'calm'|'dense', headings: 'plain'|'serif'} */
    public function settings(): array
    {
        $settings = fn (string ...$values): array => array_combine(['menu', 'bar', 'corners', 'spacing', 'headings'], $values);

        return match ($this) {
            self::Storefront => $settings('top', 'solid', 'round', 'calm', 'plain'),
            self::Studio => $settings('top', 'light', 'square', 'calm', 'serif'),
            self::Care => $settings('side', 'light', 'round', 'calm', 'plain'),
            self::Office => $settings('side', 'solid', 'square', 'dense', 'plain'),
            self::Workshop => $settings('top', 'deep', 'square', 'dense', 'plain'),
        };
    }

    public function hasSideMenu(): bool
    {
        return $this->settings()['menu'] === 'side';
    }

    /** For the body of the page, such as "style-care menu-side bar-light corners-round spacing-calm headings-plain". */
    public function classes(): string
    {
        $settings = $this->settings();

        return "style-{$this->value} ".implode(' ', array_map(fn (string $name, string $value): string => "{$name}-{$value}", array_keys($settings), $settings));
    }
}
