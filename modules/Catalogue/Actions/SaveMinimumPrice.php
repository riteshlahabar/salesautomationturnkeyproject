<?php

namespace Modules\Catalogue\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Shared\Support\Money;

/**
 * Takes rupees as typed and stores paise.
 */
class SaveMinimumPrice
{
    /**
     * @param  array{solution: string, minimum_price: string|int, is_active?: bool}  $data  already validated
     */
    public function handle(MinimumPrice $price, array $data): MinimumPrice
    {
        $price->fill([
            ...Arr::only($data, ['solution', 'is_active']),
            'minimum_price_paise' => Money::toPaise((string) $data['minimum_price']),
        ]);

        DB::transaction(fn (): bool => $price->save());

        return $price;
    }
}
