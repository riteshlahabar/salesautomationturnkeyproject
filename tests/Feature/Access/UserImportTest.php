<?php

namespace Tests\Feature\Access;

use Modules\Access\Filament\Resources\Users\Pages\ListUsers;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Tests\PanelTestCase;

class UserImportTest extends PanelTestCase
{
    public function test_imported_users_cannot_sign_in_until_a_password_is_set(): void
    {
        $this->signInAsSuperAdministrator();
        $role = Role::factory()->create(['name' => 'Sales']);

        $this->importCsv(ListUsers::class, "Name,Email,Role,Active\nAsha,Asha@Example.com,sales,Yes\n")
            ->assertNotified('Import finished');

        $user = User::query()->where('email', 'asha@example.com')->sole();
        $this->assertTrue($user->role->is($role));
        foreach (['', 'password', 'Asha', 'asha@example.com'] as $guess) {
            $this->assertFalse(password_verify($guess, $user->password));
        }
    }

    public function test_an_import_keeps_the_password_of_an_existing_user(): void
    {
        $this->signInAsSuperAdministrator();
        $user = User::factory()->create(['email' => 'asha@example.com']);

        $this->importCsv(ListUsers::class, "Name,Email,Role\nNew name,asha@example.com,{$user->role->name}\n")
            ->assertNotified('Import finished');

        $this->assertSame('New name', $user->refresh()->name);
        $this->assertTrue(password_verify('password', $user->password));
    }

    public function test_a_password_column_is_refused(): void
    {
        $this->signInAsSuperAdministrator();

        $this->importCsv(ListUsers::class, "Name,Email,Role,Password\nAsha,asha@example.com,Super Administrator,secret\n")
            ->assertNotified('Nothing was imported. Correct the file and try again.');

        $this->assertDatabaseMissing('users', ['email' => 'asha@example.com']);
    }

    public function test_nobody_can_switch_off_their_own_account_by_import(): void
    {
        $admin = $this->signInAsSuperAdministrator();
        User::factory()->superAdministrator()->create();

        $this->importCsv(ListUsers::class, "Name,Email,Role,Active\n{$admin->name},{$admin->email},Super Administrator,No\n")
            ->assertNotified('Nothing was imported. Correct the file and try again.');

        $this->assertTrue($admin->refresh()->is_active);
    }
}
