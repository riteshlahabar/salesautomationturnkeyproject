<?php

namespace Modules\Catalogue\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Catalogue\Actions\SaveMinimumPrice;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Rules\CatalogueRules;
use Modules\Shared\Sheets\SheetImport;
use Modules\Shared\Sheets\YesNo;
use Modules\Shared\Support\Money;

class MinimumPriceSheet extends SheetImport
{
    public function title(): string
    {
        return 'Minimum prices';
    }

    public function columns(): array
    {
        return ['solution' => 'Solution', 'minimum_price' => 'Minimum price (₹)', 'is_active' => 'Active'];
    }

    public function requiredColumns(): array
    {
        return ['solution', 'minimum_price'];
    }

    /**
     * @param  MinimumPrice  $record
     */
    public function row(Model $record): array
    {
        return [
            'solution' => $record->solution,
            'minimum_price' => Money::plain($record->minimum_price_paise),
            'is_active' => YesNo::text($record->is_active),
        ];
    }

    public function model(): string
    {
        return MinimumPrice::class;
    }

    public function keyColumn(): string
    {
        return 'solution';
    }

    public function attributes(array $cells): array
    {
        $attributes = parent::attributes($cells);
        $price = $attributes['minimum_price'];

        if ($price !== null && Money::isValid($price)) {
            $attributes['minimum_price'] = Money::plain(Money::toPaise($price));
        }

        return $attributes;
    }

    public function rules(?Model $existing): array
    {
        return CatalogueRules::minimumPrice($existing);
    }

    public function save(?Model $existing, array $attributes): Model
    {
        return app(SaveMinimumPrice::class)->handle($existing ?? new MinimumPrice, $attributes);
    }
}
