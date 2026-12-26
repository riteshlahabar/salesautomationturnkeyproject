<?php

namespace Tests\Feature\Access;

use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use Modules\Access\Filament\Resources\Users\Pages\ListUsers;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Audit\Models\AuditLog;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\EditMinimumPrice;
use Modules\Catalogue\Filament\Resources\MinimumPrices\Pages\ListMinimumPrices;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Models\Service;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PanelTestCase;

class MenuAccessTest extends PanelTestCase
{
    private const array PATHS = [
        'dashboard' => '/admin/dashboard',
        'businesses' => '/admin/businesses',
        'research' => '/admin/research',
        'solutions' => '/admin/solutions',
        'users' => '/admin/users',
        'roles' => '/admin/roles',
        'services' => '/admin/services',
        'components' => '/admin/components',
        'minimum_prices' => '/admin/minimum-prices',
        'demos' => '/admin/demos',
        'proposals' => '/admin/proposals',
        'audit_log' => '/admin/audit-log',
    ];

    public function test_super_administrator_can_open_every_menu(): void
    {
        $this->signInAsSuperAdministrator();

        foreach (self::menus() as [$menu]) {
            $this->get(self::PATHS[$menu->value])->assertOk()->assertSee($menu->label());
        }
    }

    #[DataProvider('menus')]
    public function test_a_role_opens_only_its_own_menu(Menu $allowed): void
    {
        $this->signInWithMenus($allowed);

        foreach (self::PATHS as $menu => $path) {
            $this->get($path)->assertStatus($menu === $allowed->value ? 200 : 403);
        }

        $this->get('/admin')->assertRedirect(self::PATHS[$allowed->value]);
    }

    public function test_the_sidebar_shows_only_groups_with_an_allowed_menu(): void
    {
        $this->signInWithMenus(Menu::Demos, Menu::Users);

        $this->get('/admin')->assertRedirect('/admin/users');
        $this->get('/admin/users')
            ->assertSee('data-group-label="Administration"', false)
            ->assertSee('data-group-label="Sales"', false)
            ->assertDontSee('data-group-label="Catalogue"', false);
    }

    /**
     * @return array<string, array{Menu}>
     */
    public static function menus(): array
    {
        return array_column(array_map(fn (Menu $menu): array => [$menu->value, [$menu]], Menu::cases()), 1, 0);
    }

    public function test_create_and_edit_pages_are_refused_without_the_menu(): void
    {
        $records = [
            'users' => User::factory()->create(),
            'roles' => Role::factory()->create(),
            'components' => Component::factory()->create(),
            'minimum-prices' => MinimumPrice::factory()->create(),
        ];
        $this->signInWithMenus(Menu::Services);

        foreach ($records as $path => $record) {
            $this->get("/admin/{$path}/create")->assertForbidden();
            $this->get("/admin/{$path}/{$record->getKey()}/edit")->assertForbidden();
        }

        $service = Service::factory()->create();
        $this->get('/admin/services/create')->assertOk();
        $this->get("/admin/services/{$service->id}/edit")->assertOk();
    }

    public function test_pages_called_directly_are_refused_too(): void
    {
        $price = MinimumPrice::factory()->create();
        $this->signInWithMenus(Menu::Services);

        Livewire::test(ListUsers::class)->assertForbidden();
        Livewire::test(ListMinimumPrices::class)->assertForbidden();
        Livewire::test(EditMinimumPrice::class, ['record' => $price->id])->assertForbidden();
    }

    public function test_a_menu_taken_away_while_the_page_is_open_stops_the_next_change(): void
    {
        $price = MinimumPrice::factory()->create();
        $user = $this->signInWithMenus(Menu::MinimumPrices);
        $page = Livewire::test(ListMinimumPrices::class)->assertOk();

        $user->role->update(['menus' => [Menu::Services->value]]);
        $page->call('updateTableColumnState', 'is_active', (string) $price->id, false);

        $this->assertTrue($price->refresh()->is_active);
    }

    public function test_the_audit_log_cannot_be_changed_by_anybody(): void
    {
        $user = $this->signInAsSuperAdministrator();
        $entry = AuditLog::query()->firstOrFail();

        $this->assertFalse($user->can('create', $entry::class));
        $this->assertCannot($user, $entry, 'update', 'delete');
        $this->get('/admin/audit-log/create')->assertNotFound();
    }

    private function assertCannot(User $user, Model $record, string ...$abilities): void
    {
        foreach ($abilities as $ability) {
            $this->assertFalse($user->can($ability, $record));
        }
    }
}
