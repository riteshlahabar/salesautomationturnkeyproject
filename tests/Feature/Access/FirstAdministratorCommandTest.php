<?php

namespace Tests\Feature\Access;

use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Modules\Access\Models\User;
use Tests\PanelTestCase;

class FirstAdministratorCommandTest extends PanelTestCase
{
    public function test_it_creates_the_first_super_administrator(): void
    {
        $this->ask('long-pass-123', 'long-pass-123')->assertSuccessful()->run();

        $user = User::query()->sole();
        $this->assertTrue($user->role->is_super);
        $this->assertTrue(Hash::check('long-pass-123', $user->password));
    }

    public function test_weak_or_different_passwords_are_refused(): void
    {
        $this->ask('short', 'short')->assertFailed()->run();
        $this->ask('long-pass-123', 'long-pass-124')->assertFailed()->run();

        $this->assertDatabaseEmpty('users');
    }

    public function test_it_stops_when_there_is_an_active_super_administrator(): void
    {
        User::factory()->superAdministrator()->create();

        $this->artisan('admin:create-first')->assertFailed()->run();

        $this->assertDatabaseCount('users', 1);
    }

    private function ask(string $password, string $again): PendingCommand
    {
        return $this->artisan('admin:create-first')
            ->expectsQuestion('Name', 'Owner')
            ->expectsQuestion('Email', 'owner@example.com')
            ->expectsQuestion('Password (10 or more, with letters and numbers)', $password)
            ->expectsQuestion('Password again', $again)
            ->doesntExpectOutputToContain($password);
    }
}
