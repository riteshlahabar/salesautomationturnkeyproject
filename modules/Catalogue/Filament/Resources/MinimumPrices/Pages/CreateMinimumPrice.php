<?php

namespace Modules\Catalogue\Filament\Resources\MinimumPrices\Pages;

use Modules\Catalogue\Actions\SaveMinimumPrice;
use Modules\Catalogue\Filament\Resources\MinimumPrices\MinimumPriceResource;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Shared\Filament\CreatePage;

class CreateMinimumPrice extends CreatePage
{
    protected static string $resource = MinimumPriceResource::class;

    protected function store(array $data): MinimumPrice
    {
        return app(SaveMinimumPrice::class)->handle(new MinimumPrice, $data);
    }
}
