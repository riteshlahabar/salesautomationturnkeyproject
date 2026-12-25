<?php

namespace Modules\Access\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Modules\Access\Actions\EnsureSuperAdministratorRole;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role_id' => Role::factory(),
            'is_active' => true,
        ];
    }

    public function superAdministrator(): static
    {
        return $this->state(fn (): array => ['role_id' => app(EnsureSuperAdministratorRole::class)->handle()->getKey()]);
    }

    public function withMenus(Menu ...$menus): static
    {
        return $this->state(['role_id' => Role::factory()->menus(...$menus)]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
