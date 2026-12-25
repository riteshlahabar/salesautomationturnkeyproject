<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Collection;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Solution\Data\MinimumPriceChoice;
use Modules\Solution\Models\Solution;

/** The minimum price of a saved solution: the one a person chose, or else the one that matches. */
class MinimumPriceFinder
{
    public function __construct(
        private readonly MinimumPriceResolver $resolver,
        private readonly SolutionKinds $kinds,
    ) {}

    /** @param  Collection<int, MinimumPrice>  $active  By id */
    public function for(Solution $solution, Collection $active): MinimumPriceChoice
    {
        $chosen = $active->get($solution->chosen_minimum_price_id);

        return $chosen !== null
            ? new MinimumPriceChoice($chosen, "A person chose the minimum price \"{$chosen->solution}\".")
            : $this->resolver->resolve($active, $solution->minimum_price_ids, $this->kinds->ofMain($solution));
    }
}
