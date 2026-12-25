<?php

namespace Modules\Solution\Data;

use Illuminate\Support\Collection;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Models\Service;

final readonly class ActiveCatalogue
{
    /**
     * @param  Collection<int, Service>  $services  By id
     * @param  Collection<int, Component>  $components  By id
     * @param  Collection<int, MinimumPrice>  $minimumPrices  By id
     */
    public function __construct(
        public Collection $services,
        public Collection $components,
        public Collection $minimumPrices,
    ) {}
}
