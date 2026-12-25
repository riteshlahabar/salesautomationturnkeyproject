<?php

namespace Modules\Catalogue\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Shared\Repositories\TextLookup;

/**
 * Adds the starting prices that are missing. A price that exists is never changed.
 */
class MinimumPriceSeeder extends Seeder
{
    private const array RUPEES = [
        'Website' => 25_000,
        'E-commerce website' => 50_000,
        'Android + backend' => 80_000,
        'Android + iOS + backend' => 150_000,
        'Android + web + iOS + backend' => 250_000,
        'CRM / ERP' => 200_000,
        'Business automation / bespoke platform' => 400_000,
    ];

    public function run(TextLookup $lookup): void
    {
        foreach (self::RUPEES as $solution => $rupees) {
            if (! $lookup->isTaken(MinimumPrice::class, 'solution', $solution)) {
                MinimumPrice::query()->create(['solution' => $solution, 'minimum_price_paise' => $rupees * 100]);
            }
        }
    }
}
