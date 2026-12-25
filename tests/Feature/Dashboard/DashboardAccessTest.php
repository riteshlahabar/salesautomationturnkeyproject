<?php

namespace Tests\Feature\Dashboard;

use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Ai\Models\AiMonthlySpend;
use Modules\Dashboard\Enums\AlertKind;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Filament\Pages\Dashboard;
use Modules\Dashboard\Filament\Pages\ProposalEngagement;
use Modules\Dashboard\Models\AlertRead;
use Modules\Dashboard\Repositories\AlertRepository;
use Modules\Demo\Enums\DemoStatus;
use Modules\Research\Enums\DossierStatus;
use Modules\Solution\Enums\SolutionStatus;
use PHPUnit\Framework\Attributes\DataProvider;

class DashboardAccessTest extends DashboardTestCase
{
    /** Words that only belong to one area. */
    private const array WORDS = [
        'businesses' => ['Businesses added', 'Rows uploaded', 'Uploaded rows to review', '/admin/businesses', '/admin/uploads', 'Businesses by type'],
        'research' => ['Researched', 'Qualified', 'Research failed', 'Best Prospect', '/admin/research', 'Best opportunities', 'Businesses by score', 'Businesses by kind of opportunity'],
        'solutions' => ['Solution ready', 'Solutions that need a decision', 'Stuck Solution', 'Estimated value by solution'],
        'demos' => ['Demo ready', 'Demos blocked by their test', 'Stuck Demo'],
        'proposals' => ['Proposal made', "Today's target", 'First-time proposal value', 'Won and lost', 'Deal value', 'Proposal sent', 'High interest', 'Meeting booked', 'Asha Patil', '+919876543210', 'TK-7', 'Latest visits', 'Alerts', '/admin/engagement'],
        'ai_spending' => ['AI spending this month', '$9.50', 'monthly AI limit'],
    ];

    public function test_the_super_administrator_sees_everything(): void
    {
        $this->fillEveryArea();
        $this->signInAsSuperAdministrator();

        $page = $this->get(self::PATH)->assertOk();

        foreach (self::WORDS as $words) {
            array_map(fn (string $word) => $page->assertSee($word), $words);
        }
    }

    #[DataProvider('areas')]
    public function test_a_role_sees_only_the_areas_of_its_menus(Area $area): void
    {
        $this->fillEveryArea();
        $menu = $area->menu();
        $this->signInWithMenus(...array_filter([Menu::Dashboard, $menu]));

        $page = $this->get(self::PATH)->assertOk();

        foreach (self::WORDS as $name => $words) {
            foreach ($words as $word) {
                $name === $area->value && $menu !== null ? $page->assertSee($word) : $page->assertDontSee($word);
            }
        }
    }

    /** @return array<string, array{Area}> */
    public static function areas(): array
    {
        return array_column(array_map(fn (Area $area): array => [$area->value, [$area]], Area::cases()), 1, 0);
    }

    public function test_signing_in_opens_the_dashboard_first(): void
    {
        $this->signInAsSuperAdministrator();

        $this->get('/admin')->assertRedirect(self::PATH);
        $this->get(self::PATH)->assertOk();
    }

    public function test_a_user_without_the_dashboard_lands_on_the_first_allowed_page(): void
    {
        $this->signInWithMenus(Menu::Services, Menu::Research);

        $this->get('/admin')->assertRedirect('/admin/research');
        $this->get(self::PATH)->assertForbidden();
        Livewire::test(Dashboard::class)->assertForbidden();
    }

    public function test_a_user_without_any_page_is_told_so_and_not_sent_round_for_ever(): void
    {
        $this->signIn(User::factory()->withMenus()->create());

        $this->get('/admin')->assertForbidden()->assertSee('Your role has no page to open yet');
    }

    public function test_the_engagement_page_and_the_alerts_need_the_proposals_menu(): void
    {
        $this->fillEveryArea();
        $this->signInWithMenus(Menu::Dashboard, Menu::Businesses, Menu::Research, Menu::Demos);

        $this->get('/admin/engagement/7')->assertForbidden();
        $this->get('/admin/engagement/999')->assertForbidden();
        Livewire::test(ProposalEngagement::class, ['proposal' => 7])->assertForbidden();
        Livewire::test(Dashboard::class)->call('markAllAlertsRead', PHP_INT_MAX)->assertForbidden();
        $this->assertSame(0, AlertRead::query()->count());
        $this->assertNull(Dashboard::getNavigationBadge());
    }

    public function test_a_menu_taken_away_while_the_page_is_open_hides_its_numbers(): void
    {
        $this->fillEveryArea();
        $user = $this->signInWithMenus(Menu::Dashboard, Menu::Research);
        $page = Livewire::test(Dashboard::class)->assertSee('Best Prospect');

        $user->role->update(['menus' => [Menu::Dashboard->value]]);
        $page->call('$refresh')->assertDontSee('Best Prospect');

        $user->role->update(['menus' => [Menu::Research->value]]);
        $page->call('$refresh')->assertForbidden();
    }

    private function fillEveryArea(): void
    {
        $this->research($this->business('Best Prospect'), score: 90);
        $this->research($this->business('Failed Research'), DossierStatus::Failed, null);
        $this->solution($this->research($this->business('Stuck Solution'), completedAt: '2026-12-01 05:00:00'), SolutionStatus::NeedsPerson);
        $this->demo($this->solution($this->research($this->business('Stuck Demo'), completedAt: '2026-12-01 05:00:00')), DemoStatus::Blocked);

        $proposal = $this->sentProposal(7, values: ['visits' => 2, 'last_activity_at' => now(), 'high_interest_announced_at' => now()]);
        $meeting = $this->meeting($proposal, '2026-12-25 09:00:00');
        app(AlertRepository::class)->add(AlertKind::MeetingBooked, 7, $meeting->id);

        AiMonthlySpend::create(['month' => '2026-12', 'spent_nano_usd' => 9_500_000_000]);
    }
}
