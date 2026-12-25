<?php

namespace Modules\Demo\Design;

use Modules\Shared\Support\Colour;

/** How one demo looks, and why. Saved with the version. */
final readonly class Design
{
    /** @param  bool  $isFromWebsite  False: the colours belong to the kind of business */
    public function __construct(
        public Style $style,
        public Colour $brand,
        public Colour $accent,
        public bool $isFromWebsite,
        public Trade $trade,
        public SolutionKind $solution,
    ) {}

    /** @return array<string, string> The settings of the style are written out, so a version explains itself later too */
    public function toArray(): array
    {
        return [
            'style' => $this->style->value,
            ...$this->style->settings(),
            'brand' => $this->brand->hex(),
            'accent' => $this->accent->hex(),
            'colours_from' => $this->isFromWebsite ? 'website' : 'business_type',
            'trade' => $this->trade->value,
            'solution' => $this->solution->value,
        ];
    }

    /** @param  array<string, string>  $saved */
    public static function fromArray(array $saved): self
    {
        return new self(
            Style::from($saved['style']),
            Colour::parse($saved['brand']),
            Colour::parse($saved['accent']),
            $saved['colours_from'] === 'website',
            Trade::from($saved['trade']),
            SolutionKind::from($saved['solution']),
        );
    }
}
