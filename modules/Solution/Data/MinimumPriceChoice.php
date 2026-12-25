<?php

namespace Modules\Solution\Data;

use Modules\Catalogue\Models\MinimumPrice;

final readonly class MinimumPriceChoice
{
    /** @param  MinimumPrice|null  $price  Null when no active minimum price fits */
    public function __construct(
        public ?MinimumPrice $price,
        public string $explanation,
    ) {}
}
