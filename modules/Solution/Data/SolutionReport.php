<?php

namespace Modules\Solution\Data;

use Illuminate\Support\Collection;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\TechnologyOpportunity;
use Modules\Solution\Enums\FlagKind;
use Modules\Solution\Models\PriceCalculation;
use Modules\Solution\Models\Solution;

/** What one user may see of a solution. */
final readonly class SolutionReport
{
    /**
     * @param  Collection<int, ResearchClaim>  $claims  By id
     * @param  Collection<int, TechnologyOpportunity>  $opportunities  By id
     * @param  list<array{kind: FlagKind, text: string}>  $flags
     * @param  int|null  $pricePaise  Null when there is no price yet
     * @param  array<int, int>  $optionalPricesPaise  By module id
     * @param  Collection<int, PriceCalculation>|null  $history  Newest first, with cost and margin. Null when the user may not see them
     */
    public function __construct(
        public Solution $solution,
        public Collection $claims,
        public Collection $opportunities,
        public array $flags,
        public ?int $pricePaise,
        public array $optionalPricesPaise,
        public ?Collection $history,
    ) {}

    /** The price that counts now, with cost and margin. Null when there is none or the user may not see it. */
    public function currentCalculation(): ?PriceCalculation
    {
        return $this->history?->first();
    }
}
