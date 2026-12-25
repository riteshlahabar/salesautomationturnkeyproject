<?php

namespace Tests\Feature\Access;

use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Access\Filament\Pages\Login;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Models\AuditLog;
use Tests\PanelTestCase;

class LoginTest extends PanelTestCase
{
    public function test_home_goes_to_the_panel_and_the_panel_to_login(): void
    {
        $this->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertDontSee('Remember me');
    }

    public function test_an_active_user_can_sign_in_with_any_letter_case(): void
    {
        $user = User::factory()->create(['email' => 'ravi@example.com']);

        $this->login('Ravi@Example.com', 'password')->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(AuditAction::Login, AuditLog::query()->latest('id')->first()->action);
    }

    public function test_required_fields_have_their_own_messages(): void
    {
        $this->login('', '')->assertHasFormErrors(['email' => 'required', 'password' => 'required']);
    }

    public function test_a_wrong_password_is_refused_and_recorded_without_the_password(): void
    {
        User::factory()->create(['email' => 'ravi@example.com']);

        $this->login('ravi@example.com', 'wrong-Secret-1')->assertHasFormErrors(['email']);

        $this->assertGuest();
        $entry = AuditLog::query()->where('action', AuditAction::FailedLogin)->sole();
        $this->assertSame('ravi@example.com', $entry->record_name);
        $this->assertNotNull($entry->ip_address);
        $this->assertStringNotContainsString('wrong-Secret-1', $entry->toJson());
    }

    public function test_inactive_users_and_users_of_an_inactive_role_are_refused(): void
    {
        User::factory()->inactive()->create(['email' => 'off@example.com']);
        User::factory()->for(Role::factory()->inactive())->create(['email' => 'role-off@example.com']);

        foreach (['off@example.com', 'role-off@example.com'] as $email) {
            $this->login($email, 'password')->assertHasFormErrors(['email']);
            $this->assertGuest();
        }

        $this->assertSame(2, AuditLog::query()->where('action', AuditAction::FailedLogin)->count());
    }

    public function test_switching_off_a_user_ends_the_open_session(): void
    {
        $user = $this->signInAsSuperAdministrator();
        $this->get('/admin/users')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_switching_off_a_role_ends_the_open_session(): void
    {
        $user = $this->signIn(User::factory()->create());
        $this->get('/admin/services')->assertOk();

        $user->role->update(['is_active' => false]);

        $this->get('/admin/services')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'ravi@example.com']);

        for ($try = 1; $try <= 5; $try++) {
            $this->login('ravi@example.com', 'wrong');
        }

        $this->login('ravi@example.com', 'password')->assertNotified();
        $this->assertGuest();
    }

    public function test_logout_is_recorded(): void
    {
        $user = $this->signInAsSuperAdministrator();

        $this->post('/admin/logout')->assertRedirect();

        $this->assertFalse(Auth::check());
        $entry = AuditLog::query()->where('action', AuditAction::Logout)->sole();
        $this->assertSame($user->id, $entry->user_id);
    }

    private function login(string $email, string $password): Testable
    {
        return Livewire::test(Login::class)
            ->fillForm(['email' => $email, 'password' => $password])
            ->call('authenticate');
    }
}
