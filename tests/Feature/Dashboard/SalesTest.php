<?php

namespace Tests\Feature\Dashboard;

use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Dashboard\Data\Count;
use Modules\Dashboard\Enums\DashboardPeriod;
use Modules\Dashboard\Services\Pipeline;
use Modules\Dashboard\Services\Sales;
use Modules\Dashboard\Support\TopCounts;
use Modules\Proposal\Actions\RecordResult;
use Modules\Proposal\Data\ResultInput;
use Modules\Proposal\Enums\LostReason;
use Modules\Solution\Models\PriceCalculation;

class SalesTest extends DashboardTestCase
{
    public function test_the_first_sent_version_counts_once_on_its_day(): void
    {
        $dairy = $this->business('Asha Dairy');
        $dairy->update(['business_type' => 'Dairy']);
        $asha = $this->proposal($dairy, [1 => 100_000, 2 => 150_000, 3 => 900_000]);
        // Version 1 was approved but never arrived, so version 2 is what the client got first.
        $this->sentProposal($asha->id, [2 => '2026-12-24 18:30:00', 3 => self::NOW]);

        $tools = $this->business('Ravi Tools');
        $tools->update(['business_type' => 'dairy']);
        $this->sentProposal($this->proposal($tools, [1 => 50_000], 'Website')->id, [1 => '2026-12-24 18:29:59']);
        $this->sentProposal($this->proposal($this->business('No Type'), [1 => 30_000], 'Website')->id, [1 => '2026-12-20 05:00:00']);
        $this->sentProposal($this->proposal($this->business('Not sent'), [1 => 700_000])->id, []);
        $old = $this->proposal($this->business('Old'), [1 => 800_000, 2 => 800_000]);
        $this->sentProposal($old->id, [1 => '2026-11-01 05:00:00', 2 => self::NOW]);

        $today = app(Sales::class)->value(DashboardPeriod::Today->start());
        $this->assertSame([15_000_000, 15_000_000, 50_000_000, 30], [$today->today, $today->period, $today->target, $today->percentOfTarget()]);

        $week = app(Sales::class)->value(DashboardPeriod::SevenDays->start());
        $this->assertSame([15_000_000, 23_000_000], [$week->today, $week->period]);
        $this->assertSame(['Dairy' => 20_000_000, 'No business type' => 3_000_000], $this->byLabel($week->byIndustry));
        $this->assertSame(['CRM / ERP' => 15_000_000, 'Website' => 8_000_000], $this->byLabel($week->bySolution));
    }

    public function test_a_new_price_of_the_solution_does_not_change_the_value(): void
    {
        $proposal = $this->proposal($this->business(), [1 => 100_000]);
        $this->sentProposal($proposal->id);
        // Without events, or the Proposal module starts a new version.
        PriceCalculation::withoutEvents(fn () => $this->price($proposal->versions()->sole()->demoVersion->demo->solution, 400_000));

        $value = app(Sales::class)->value(DashboardPeriod::Today->start());

        $this->assertSame([10_000_000, ['CRM / ERP' => 10_000_000]], [$value->today, $this->byLabel($value->bySolution)]);
    }

    public function test_the_page_shows_the_target_and_the_total_only_once(): void
    {
        $this->signInAsSuperAdministrator();
        $this->sentProposal($this->proposal($this->business(), [1 => 600_000])->id);

        $this->get(self::PATH)->assertOk()
            ->assertSeeInOrder(["Today's target", '₹5,00,000 of first-time proposal value a day', '120% of the target', '₹6,00,000', 'width: 100%'], false)
            ->assertDontSee('<p class="dash-total">', false);
        $this->get(self::PATH.'?period=7-days')->assertOk()->assertSee('<p class="dash-total">₹6,00,000</p>', false);

        config(['dashboard.daily_target_rupees' => 1_200_000]);
        $this->get(self::PATH)->assertSee('₹12,00,000 of first-time')->assertSee('50% of the target');
        config(['dashboard.daily_target_rupees' => 0]);
        $this->get(self::PATH)->assertOk()->assertSee('0% of the target');
    }

    public function test_a_proposal_is_made_once_and_only_when_it_is_written(): void
    {
        $this->signInAsSuperAdministrator();
        $this->proposal($this->business(), [1 => 100, 2 => 200]);
        $this->proposal($this->business('Being written'), [1 => 100])->versions()->toBase()->update(['content' => null]);

        $made = collect(app(Pipeline::class)->since(DashboardPeriod::Today->start()))->firstWhere('label', 'Proposal made');

        $this->assertSame(1, $made->number);
    }

    public function test_results_are_added_up_for_the_chosen_time(): void
    {
        $user = $this->signInAsSuperAdministrator();
        $this->travelTo('2026-12-20 05:00:00');
        $this->record($user, 'Earlier', ResultInput::won(10_000_000, 0));
        $this->travelTo(self::NOW);
        $this->record($user, 'Won', ResultInput::won(20_000_000, 5_000_000));
        $this->record($user, 'Lost 1', ResultInput::lost(LostReason::Competitor, null));
        $this->record($user, 'Lost 2', ResultInput::lost(LostReason::Competitor, null));
        $this->record($user, 'Lost 3', ResultInput::lost(LostReason::NoBudget, null));

        $today = app(Sales::class)->results(DashboardPeriod::Today->start());
        $this->assertSame([1, 20_000_000, 5_000_000, 3], [$today->won, $today->dealValue, $today->advance, $today->lost]);
        $this->assertSame(['Chose a competitor' => 2, 'No budget' => 1], $this->byLabel($today->lostReasons));

        $this->get(self::PATH)->assertOk()->assertSeeInOrder(['Won and lost', '₹2,00,000', '₹50,000', 'Why lost', 'Chose a competitor']);
        $this->get(self::PATH.'?period=7-days')->assertOk()->assertSeeInOrder(['Won and lost', '₹3,00,000', '₹50,000']);
    }

    public function test_money_of_proposals_needs_the_proposals_menu_and_cost_is_never_shown(): void
    {
        $proposal = $this->proposal($this->business(), [1 => 123_400]);
        $this->sentProposal($proposal->id);
        $user = User::factory()->superAdministrator()->create();
        app(RecordResult::class)->handle($user, $proposal->id, ResultInput::won(11_110_000, 2_220_000));
        $money = ['₹1,23,400', '₹1,11,100', '₹22,200'];

        $this->signInWithMenus(...array_filter(Menu::cases(), fn (Menu $menu): bool => $menu !== Menu::Proposals));
        $page = $this->get(self::PATH)->assertOk()->assertDontSee(["Today's target", 'First-time proposal value', 'Won and lost', ...$money]);
        $page->assertDontSee(['77,777', '66,666', '41.52']);

        $this->signInWithMenus(Menu::Dashboard, Menu::Proposals);
        $this->get(self::PATH)->assertOk()->assertSee($money)->assertDontSee('Estimated value by solution');

        $this->signInAsSuperAdministrator();
        $this->get(self::PATH)->assertOk()->assertDontSee(['77,777', '66,666', '41.52']);
    }

    public function test_a_long_list_ends_with_one_line_for_the_rest(): void
    {
        $rows = array_map(fn (int $number): array => ["Type {$number}", $number], range(1, 10));

        $counts = $this->byLabel(TopCounts::of([...$rows, ['TYPE 1', 100], [null, 1]], 'No type'));

        $this->assertSame(['Type 1', 'Type 10', 'Type 9', 'Type 8', 'Type 7', 'Type 6', 'Type 5', '4 others together'], array_keys($counts));
        $this->assertSame([101, 10], array_slice(array_values($counts), 0, 2));
        $this->assertSame(156, array_sum($counts));
        $this->assertCount(8, TopCounts::of(array_slice($rows, 0, 8), 'No type'));
        $this->assertSame([], TopCounts::of([], 'No type'));
    }

    private function record(User $user, string $business, ResultInput $input): void
    {
        $proposal = $this->proposal($this->business($business), [1 => 100]);
        $this->sentProposal($proposal->id);
        app(RecordResult::class)->handle($user, $proposal->id, $input);
    }

    /**
     * @param  list<Count>  $counts
     * @return array<string, int>
     */
    private function byLabel(array $counts): array
    {
        return array_column($counts, 'number', 'label');
    }
}
