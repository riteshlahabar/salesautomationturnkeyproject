<?php

namespace Modules\Catalogue\Filament\Resources\MinimumPrices\Pages;

use Modules\Catalogue\Filament\Resources\MinimumPrices\MinimumPriceResource;
use Modules\Catalogue\Sheets\MinimumPriceSheet;
use Modules\Shared\Filament\ListPage;

class ListMinimumPrices extends ListPage
{
    protected static string $resource = MinimumPriceResource::class;

    protected function sheet(): MinimumPriceSheet
    {
        return new MinimumPriceSheet;
    }
}
