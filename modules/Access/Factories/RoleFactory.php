<?php

namespace Modules\Access\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\Role;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'menus' => [Menu::Services->value],
            'is_active' => true,
        ];
    }

    public function menus(Menu ...$menus): static
    {
        return $this->state(['menus' => array_map(fn (Menu $menu): string => $menu->value, $menus)]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
