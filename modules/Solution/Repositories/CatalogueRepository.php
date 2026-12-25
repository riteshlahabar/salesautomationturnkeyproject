<?php

namespace Modules\Solution\Repositories;

use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Models\Service;
use Modules\Solution\Data\ActiveCatalogue;

class CatalogueRepository
{
    /** Only what is switched on, by id. */
    public function active(): ActiveCatalogue
    {
        return new ActiveCatalogue(
            Service::query()->where('is_active', true)->orderBy('id')->get()->keyBy('id'),
            Component::query()->where('is_active', true)->orderBy('id')->get()->keyBy('id'),
            MinimumPrice::query()->where('is_active', true)->orderBy('id')->get()->keyBy('id'),
        );
    }
}
