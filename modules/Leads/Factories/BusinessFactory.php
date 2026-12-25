<?php

namespace Modules\Leads\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Leads\Models\Business;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    protected $model = Business::class;

    public function definition(): array
    {
        return [
            'business_name' => fake()->unique()->company(),
            'mobile' => fake()->unique()->numerify('9#########'),
            'city_village' => fake()->city(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
