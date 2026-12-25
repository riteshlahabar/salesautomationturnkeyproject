<?php

namespace Modules\Catalogue\Filament\Resources\MinimumPrices\Pages;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalogue\Actions\SaveMinimumPrice;
use Modules\Catalogue\Filament\Resources\MinimumPrices\MinimumPriceResource;
use Modules\Shared\Filament\EditPage;
use Modules\Shared\Support\Money;

class EditMinimumPrice extends EditPage
{
    protected static string $resource = MinimumPriceResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['minimum_price'] = Money::grouped($data['minimum_price_paise']);

        return $data;
    }

    protected function store(Model $record, array $data): Model
    {
        return app(SaveMinimumPrice::class)->handle($record, $data);
    }
}
