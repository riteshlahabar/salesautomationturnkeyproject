<?php

namespace Modules\Catalogue\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Catalogue\Models\MinimumPrice;

/**
 * @extends Factory<MinimumPrice>
 */
class MinimumPriceFactory extends Factory
{
    protected $model = MinimumPrice::class;

    public function definition(): array
    {
        return [
            'solution' => fake()->unique()->words(3, true),
            'minimum_price_paise' => fake()->numberBetween(10_000, 500_000) * 100,
            'is_active' => true,
        ];
    }
}
