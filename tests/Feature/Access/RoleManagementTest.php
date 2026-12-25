<?php

namespace Tests\Feature\Access;

use Livewire\Livewire;
use Modules\Access\Filament\Resources\Roles\Pages\CreateRole;
use Modules\Access\Filament\Resources\Roles\Pages\EditRole;
use Modules\Access\Filament\Resources\Roles\Pages\ListRoles;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Tests\PanelTestCase;

class RoleManagementTest extends PanelTestCase
{
    public function test_a_role_is_created_with_its_menus(): void
    {
        $this->signInAsSuperAdministrator();

        Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'Sales', 'menus' => ['minimum_prices', 'services']])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(['services', 'minimum_prices'], Role::query()->where('name', 'Sales')->sole()->menus);
    }

    public function test_name_and_menus_are_checked(): void
    {
        $this->signInAsSuperAdministrator();

        Livewire::test(CreateRole::class)
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'menus' => 'required'])
            ->fillForm(['name' => 'super administrator', 'menus' => ['made_up']])
            ->call('create')
            ->assertHasFormErrors(['name', 'menus']);
    }

    public function test_the_super_administrator_role_cannot_be_changed(): void
    {
        $admin = $this->signInAsSuperAdministrator();

        foreach (['update', 'delete'] as $ability) {
            $this->assertFalse($admin->can($ability, $admin->role));
        }

        $this->get("/admin/roles/{$admin->role_id}/edit")->assertForbidden();
        $this->switchActive(ListRoles::class, $admin->role, false);
        $this->assertTrue($admin->role->refresh()->is_active);
    }

    public function test_a_role_with_users_cannot_be_deleted_but_can_be_switched_off(): void
    {
        $this->signInAsSuperAdministrator();
        $role = Role::factory()->has(User::factory())->create();

        $this->deleteFromList(ListRoles::class, $role)
            ->assertNotified('Users have this role, so it cannot be deleted. Switch it off instead.');
        $this->assertModelExists($role);

        $this->switchActive(ListRoles::class, $role, false);
        $this->assertFalse($role->refresh()->is_active);
    }

    public function test_an_unused_role_can_be_deleted(): void
    {
        $this->signInAsSuperAdministrator();
        $role = Role::factory()->create();

        $this->deleteFromList(ListRoles::class, $role);

        $this->assertModelMissing($role);
    }

    public function test_nobody_can_switch_off_their_own_role(): void
    {
        $user = $this->signInWithMenus(Menu::Roles);

        $this->switchActive(ListRoles::class, $user->role, false)->assertNotified('You cannot switch off your own role.');
        Livewire::test(EditRole::class, ['record' => $user->role_id])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertNotified('You cannot switch off your own role.');

        $this->assertTrue($user->role->refresh()->is_active);
    }
}
