<?php

namespace Tests\Feature\Access;

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Access\Actions\DeleteUser;
use Modules\Access\Actions\SaveRole;
use Modules\Access\Actions\SaveUser;
use Modules\Access\Actions\SetUserActive;
use Modules\Access\Filament\Resources\Roles\Pages\EditRole;
use Modules\Access\Filament\Resources\Roles\Pages\ListRoles;
use Modules\Access\Filament\Resources\Users\Pages\CreateUser;
use Modules\Access\Filament\Resources\Users\Pages\EditUser;
use Modules\Access\Filament\Resources\Users\Pages\ListUsers;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Shared\Exceptions\ActionRefused;
use Tests\PanelTestCase;

/**
 * Nobody can give or take more rights than they have.
 */
class PrivilegeTest extends PanelTestCase
{
    private User $super;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->super = User::factory()->superAdministrator()->create(['email' => 'boss@example.com']);
        $this->manager = $this->signInWithMenus(Menu::Users, Menu::Roles, Menu::Services);
    }

    public function test_a_manager_cannot_touch_a_super_administrator(): void
    {
        $this->get("/admin/users/{$this->super->id}/edit")->assertForbidden();
        $this->switchActive(ListUsers::class, $this->super, false);
        Livewire::test(ListUsers::class)->assertActionHidden(
            TestAction::make('delete')->table($this->super),
        );

        $this->assertTrue($this->super->refresh()->is_active);
    }

    public function test_a_manager_cannot_make_a_super_administrator_or_a_stronger_user(): void
    {
        $stronger = Role::factory()->menus(Menu::AuditLog)->create();

        foreach ([$this->super->role, $stronger] as $role) {
            Livewire::test(CreateUser::class)
                ->fillForm(['name' => 'X', 'email' => 'x@example.com', 'password' => 'long-pass-123', 'role_id' => $role->id])
                ->call('create')
                ->assertHasFormErrors(['role_id']);
            Livewire::test(EditUser::class, ['record' => $this->manager->id])
                ->fillForm(['role_id' => $role->id])
                ->call('save')
                ->assertHasFormErrors(['role_id']);
        }

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
        $this->assertFalse($this->manager->refresh()->role->is_super);
    }

    public function test_a_manager_can_give_only_menus_they_have(): void
    {
        Livewire::test(EditRole::class, ['record' => $this->manager->role_id])
            ->fillForm(['menus' => ['users', 'roles', 'audit_log']])
            ->call('save')
            ->assertHasFormErrors(['menus']);

        $stronger = Role::factory()->menus(Menu::MinimumPrices)->create();
        $this->get("/admin/roles/{$stronger->id}/edit")->assertForbidden();
        $this->assertFalse($this->manager->role->refresh()->allows(Menu::AuditLog));
    }

    public function test_the_actions_refuse_even_without_the_screens(): void
    {
        $refused = [
            fn () => app(DeleteUser::class)->handle($this->manager, $this->super),
            fn () => app(SetUserActive::class)->handle($this->manager, $this->super, false),
            fn () => app(SaveUser::class)->handle($this->manager, $this->super, ['name' => 'X', 'email' => 'x@example.com', 'role_id' => $this->manager->role_id]),
            fn () => app(SaveUser::class)->handle($this->manager, $this->manager, ['name' => 'X', 'email' => 'x@example.com', 'role_id' => $this->super->role_id]),
            fn () => app(SaveRole::class)->handle($this->manager, null, ['name' => 'X', 'menus' => ['audit_log']]),
            fn () => app(SaveRole::class)->handle($this->super, $this->super->role, ['name' => 'X', 'menus' => ['users']]),
        ];

        foreach ($refused as $index => $attempt) {
            try {
                $attempt();
                $this->fail("Attempt {$index} was not refused.");
            } catch (ActionRefused) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('boss@example.com', $this->super->refresh()->email);
    }

    public function test_an_import_cannot_go_around_the_rules(): void
    {
        $files = [
            [ListUsers::class, "Name,Email,Role\nEvil,evil@example.com,Super Administrator\n"],
            [ListUsers::class, "Name,Email,Role\nMe,{$this->manager->email},Super Administrator\n"],
            [ListUsers::class, "Name,Email,Role,Active\nBoss,boss@example.com,Super Administrator,No\n"],
            [ListRoles::class, "Name,Menus allowed\nHelper,\"Services, Audit log\"\n"],
            [ListRoles::class, "Name,Menus allowed,Active\nSuper Administrator,Services,No\n"],
        ];

        foreach ($files as [$page, $csv]) {
            $this->importCsv($page, $csv)->assertNotified('Nothing was imported. Correct the file and try again.');
        }

        $this->assertDatabaseMissing('users', ['email' => 'evil@example.com']);
        $this->assertDatabaseMissing('roles', ['name' => 'Helper']);
        $this->assertFalse($this->manager->refresh()->role->is_super);
        $this->assertTrue($this->super->refresh()->is_active);
        $this->assertTrue($this->super->role->is_active);
    }
}
