<?php

namespace Modules\Solution\Data;

/** Everything that follows from one selling price, in paise. Internal, except the price and the milestones. */
final readonly class PriceTerms
{
    /** @param  list<array{name: string, percent: int, amount_paise: int}>  $milestones */
    public function __construct(
        public int $pricePaise,
        public int $targetClosePaise,
        public int $negotiationLowPaise,
        public int $grossMarginPaise,
        public int $grossMarginBasisPoints,
        public array $milestones,
    ) {}

    /** @return array<string, mixed> Fields of a PriceCalculation */
    public function toArray(): array
    {
        return [
            'price_paise' => $this->pricePaise,
            'target_close_paise' => $this->targetClosePaise,
            'negotiation_low_paise' => $this->negotiationLowPaise,
            'gross_margin_paise' => $this->grossMarginPaise,
            'gross_margin_basis_points' => $this->grossMarginBasisPoints,
            'milestones' => $this->milestones,
        ];
    }
}
