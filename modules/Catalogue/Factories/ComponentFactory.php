<?php

namespace Modules\Catalogue\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Catalogue\Enums\Readiness;
use Modules\Catalogue\Models\Component;

/**
 * @extends Factory<Component>
 */
class ComponentFactory extends Factory
{
    protected $model = Component::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'readiness' => fake()->randomElement(Readiness::cases()),
            'capabilities' => fake()->sentence(),
            'limitations' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
