<?php

namespace Tests\Feature\Access;

use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Access\Filament\Resources\Users\Pages\CreateUser;
use Modules\Access\Filament\Resources\Users\Pages\EditUser;
use Modules\Access\Filament\Resources\Users\Pages\ListUsers;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Models\AuditLog;
use Tests\PanelTestCase;

class UserManagementTest extends PanelTestCase
{
    public function test_a_user_is_created_with_a_hashed_password_and_recorded(): void
    {
        $admin = $this->signInAsSuperAdministrator();
        $role = Role::factory()->create();

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Ravi', 'email' => 'Ravi@Example.com', 'password' => 'long-pass-123', 'role_id' => $role->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'ravi@example.com')->sole();
        $this->assertTrue(Hash::check('long-pass-123', $user->password));
        $this->assertTrue($user->role->is($role));
        $this->assertTrue($user->is_active);

        $entry = AuditLog::query()->where('action', AuditAction::Created)->where('record_type', 'User')->latest('id')->first();
        $this->assertSame($admin->id, $entry->user_id);
        $this->assertSame($role->name, $entry->new_values['role']);
        $this->assertSame('[hidden]', $entry->new_values['password']);
        $this->assertStringNotContainsString($user->password, $entry->toJson());
    }

    public function test_every_field_has_its_own_message(): void
    {
        $this->signInAsSuperAdministrator();
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(CreateUser::class)
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'email' => 'required', 'password' => 'required', 'role_id' => 'required'])
            ->fillForm(['name' => 'A', 'email' => 'TAKEN@example.com', 'password' => 'short', 'role_id' => 999999])
            ->call('create')
            ->assertHasFormErrors(['email', 'password', 'role_id'])
            ->assertHasNoFormErrors(['name']);
    }

    public function test_an_empty_password_on_edit_keeps_the_old_one(): void
    {
        $this->signInAsSuperAdministrator();
        $user = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->assertFormSet(['password' => null])
            ->fillForm(['name' => 'New name'])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('New name', $user->name);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_the_password_hash_is_not_sent_to_the_browser(): void
    {
        $this->signInAsSuperAdministrator();
        $user = User::factory()->create();

        $html = $this->get("/admin/users/{$user->id}/edit")->assertOk()->getContent();

        $this->assertStringNotContainsString($user->password, html_entity_decode($html));
        $this->assertStringNotContainsString($user->password, stripslashes(html_entity_decode($html)));
    }

    public function test_nobody_can_delete_or_switch_off_their_own_account(): void
    {
        $admin = $this->signInAsSuperAdministrator();
        User::factory()->superAdministrator()->create();

        $this->deleteFromList(ListUsers::class, $admin)->assertNotified('You cannot delete your own account.');
        $this->switchActive(ListUsers::class, $admin, false)->assertNotified('You cannot switch off your own account.');
        Livewire::test(EditUser::class, ['record' => $admin->id])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertNotified('You cannot switch off your own account.');

        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_the_last_super_administrator_cannot_be_demoted(): void
    {
        $admin = $this->signInAsSuperAdministrator();
        $other = Role::factory()->create();
        $demote = fn () => Livewire::test(EditUser::class, ['record' => $admin->id])
            ->fillForm(['role_id' => $other->id])
            ->call('save');

        $demote()->assertNotified('At least one active Super Administrator must remain.');
        $this->assertTrue($admin->refresh()->role->is_super);

        User::factory()->superAdministrator()->create();
        $demote();
        $this->assertFalse($admin->refresh()->role->is_super);
    }

    public function test_another_user_can_be_switched_off_and_deleted(): void
    {
        $this->signInAsSuperAdministrator();
        $user = User::factory()->create();

        $this->switchActive(ListUsers::class, $user, false);
        $this->assertFalse($user->refresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'switched_off', 'record_id' => $user->id]);

        $this->deleteFromList(ListUsers::class, $user);
        $this->assertModelMissing($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'deleted', 'record_type' => 'User', 'record_id' => $user->id]);
    }
}
