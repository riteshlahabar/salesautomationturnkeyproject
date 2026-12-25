<?php

namespace Tests\Feature\Solution;

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Catalogue\Enums\Readiness;
use Modules\Leads\Filament\Resources\Businesses\Pages\ListBusinesses;
use Modules\Leads\Models\Business;
use Modules\Solution\Actions\OverridePrice;
use Modules\Solution\Filament\Resources\Solutions\Pages\ListSolutions;
use Modules\Solution\Filament\Resources\Solutions\Pages\ViewSolution;
use Modules\Solution\Models\Solution;
use Modules\Solution\Sheets\SolutionSheet;

class SolutionScreenTest extends SolutionTestCase
{
    /** Cost, margin, target, lowest price and minimum of the solution in priced(), as shown and as stored. */
    private const array INTERNAL = [
        '₹70,000', '7000000', '₹40,000', '4000000', '₹65,000', '6500000', '48.14',
        '₹1,29,000', '12900000', '₹1,22,000', '12200000', '₹1,00,000', '10000000', '₹80,000', '8000000',
        'CRM / ERP', 'Gross margin', 'Target close', 'Negotiation', 'Price history', 'Payment with the order',
        'cost_paise', 'gross_margin', 'minimum_price_paise', 'not realistic',
    ];

    private function signInAs(User $user): User
    {
        $this->actingAs($user);

        return $user;
    }

    private function signInWith(Menu ...$menus): User
    {
        return $this->signInAs(User::factory()->withMenus(...$menus)->create());
    }

    private function signInAsAdministrator(): User
    {
        return $this->signInAs(User::factory()->superAdministrator()->create(['name' => 'Meera']));
    }

    private function priced(): Solution
    {
        $this->minimumPrice('CRM / ERP', 100_000);
        $extra = $this->minimumPrice('Offers', 80_000);
        $component = $this->catalogueComponent(Readiness::Configurable);

        return $this->solve([
            'modules' => [$this->module(['service' => "S{$this->service()->id}", 'component' => "K{$component->id}", 'fit' => 'configure'])],
            'optional_modules' => [
                $this->optionalModule(['minimum_prices' => ["P{$extra->id}"]]),
                $this->optionalModule(['name' => 'Reports', 'hours' => ['developer' => 5000, 'designer' => 0, 'tester' => 0, 'project_manager' => 0]]),
            ],
            'unrealistic_features' => [['feature' => 'Mind reading', 'reason' => 'Cannot be done.']],
        ]);
    }

    private function assertHoldsNothingInternal(string $answer): void
    {
        $answer = html_entity_decode($answer);

        foreach (self::INTERNAL as $text) {
            $this->assertStringNotContainsString($text, $answer);
        }

        // The margin as stored. On its own only: a random token or checksum in the page can hold these four digits.
        $this->assertDoesNotMatchRegularExpression('/(?<![0-9a-z])4814(?![0-9a-z])/i', $answer);
    }

    public function test_the_page_shows_the_design_and_marks_what_is_internal(): void
    {
        $solution = $this->priced();
        $this->signInWith(Menu::Solutions, Menu::Research);

        $this->get("/admin/solutions/{$solution->id}")->assertOk()
            ->assertSee('never shown to a client')
            ->assertSeeInOrder(['Status', 'Internal', 'Ready', 'Version 1', 'Complexity: Medium', 'Several users.', "/admin/research/{$this->business->id}"], false)
            ->assertSeeInOrder(['Offer', 'For the client', 'Order system for Asha Dairy', '₹1,35,000'])
            ->assertSeeInOrder(['Orders without a paper book', 'An opportunity', 'Orders for 1,200 homes are written in a book.', 'Verified fact'])
            ->assertSeeInOrder(['Order management', 'Configure', 'Custom software', 'Order book', 'Configurable'])
            ->assertSeeInOrder(['Optional modules', 'Festival offers', '₹'])
            ->assertSeeInOrder(['Unrealistic feature', 'Mind reading', 'Staff may keep using the book.']);
    }

    public function test_a_super_administrator_sees_cost_margin_and_prices(): void
    {
        $solution = $this->priced();
        $this->signInAsAdministrator();
        $page = $this->get("/admin/solutions/{$solution->id}")->assertOk();

        foreach (['₹70,000', '₹40,000', '₹65,000 (48.14%)', '₹1,29,000', '₹1,22,000', '₹1,00,000', '₹80,000', 'CRM / ERP', 'Price history', 'Payment with the order', 'not realistic'] as $text) {
            $page->assertSee($text);
        }
    }

    public function test_a_normal_role_never_gets_cost_margin_or_minimum_price(): void
    {
        $solution = $this->priced();
        $this->signInWith(...Menu::cases());

        foreach (["/admin/solutions/{$solution->id}", '/admin/solutions'] as $path) {
            $this->assertHoldsNothingInternal($this->get($path)->assertOk()->assertSee('₹1,35,000')->getContent());
        }

        foreach ([Livewire::test(ViewSolution::class, ['solution' => $solution->id]), Livewire::test(ListSolutions::class)] as $component) {
            $component->call('$refresh');
            $this->assertHoldsNothingInternal($component->html().json_encode($component->snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $this->assertHoldsNothingInternal(implode(' ', (new SolutionSheet)->row($solution->refresh())));
    }

    public function test_a_right_taken_away_hides_the_cost_on_an_open_page(): void
    {
        $solution = $this->priced();
        $user = $this->signInAsAdministrator();
        $page = Livewire::test(ViewSolution::class, ['solution' => $solution->id])
            ->assertSee('₹70,000')
            ->mountAction('change_price')
            ->fillForm(['price' => '150000', 'reason' => 'x']);

        $user->role()->associate(User::factory()->withMenus(Menu::Solutions)->create()->role)->save();

        $page->call('callMountedAction');
        $this->assertSame(1, $solution->calculations()->count());
        $this->assertHoldsNothingInternal(Livewire::test(ViewSolution::class, ['solution' => $solution->id])->html());
    }

    public function test_the_history_shows_who_when_why_and_both_prices(): void
    {
        $solution = $this->priced();
        $user = $this->signInAsAdministrator();
        $this->app->make(OverridePrice::class)->handle($user, $solution->id, 150_000_00, 'Extra training');

        $this->get("/admin/solutions/{$solution->id}")->assertOk()->assertSeeInOrder([
            'Price history', 'Meera', '₹1,35,000', '₹1,50,000', 'Extra training',
            'System', '₹1,35,000', 'Worked out from the cost.', 'are an estimate by the AI',
        ]);
    }

    public function test_text_of_the_ai_and_uploads_is_escaped(): void
    {
        $solution = $this->priced();
        $evil = '<script>alert(1)</script>';
        // Straight into the tables, because the models refuse to change a finished version.
        DB::table('solutions')->update([
            'title' => $evil, 'summary' => $evil, 'complexity_reason' => $evil, 'status_reason' => $evil,
            'needs' => json_encode([[...$solution->needs[0], 'title' => $evil, 'description' => $evil]]),
            'flags' => json_encode([['kind' => 'left_out', 'text' => $evil]]),
            'risks' => json_encode([['kind' => 'risk', 'text' => $evil]]),
        ]);
        DB::table('solution_modules')->update(['name' => $evil, 'description' => $evil, 'fit_note' => $evil]);
        $source = $this->dossier->sources()->create(['url' => 'javascript:alert(2)', 'title' => $evil, 'content' => $evil, 'fetched_at' => now()]);
        DB::table('research_claims')->update(['statement' => $evil, 'source_id' => $source->id]);
        DB::table('technology_opportunities')->update(['title' => $evil]);
        Business::query()->update(['business_name' => $evil, 'city_village' => $evil]);
        $this->signInAsAdministrator();

        foreach (["/admin/solutions/{$solution->id}", '/admin/solutions'] as $path) {
            $this->get($path)->assertOk()->assertSee($evil)->assertDontSee($evil, false)->assertDontSee('href="javascript:', false);
        }
    }

    public function test_the_list_searches_filters_sorts_and_exports(): void
    {
        $cheap = $this->priced();
        $this->business = Business::create(['business_name' => 'Tea House', 'mobile' => '9000000002', 'city_village' => 'Nashik']);
        $this->dossier = $this->newDossier();
        $this->solve(['title' => 'Tea system', 'complexity' => 'high']);
        $dear = Solution::query()->where('business_id', $this->business->id)->sole();
        $this->business = Business::create(['business_name' => 'Rice Mill', 'mobile' => '9000000003', 'city_village' => 'Nashik']);
        $this->dossier = $this->newDossier();
        $waiting = Solution::create(['business_id' => $this->business->id, 'dossier_id' => $this->dossier->id, 'version' => 1, 'status' => 'designing']);
        $this->signInWith(Menu::Solutions);

        foreach (['asc' => [$cheap, $dear, $waiting], 'desc' => [$dear, $cheap, $waiting]] as $direction => $order) {
            Livewire::test(ListSolutions::class)
                ->sortTable('currentPrice.price_paise', $direction)
                ->assertCanSeeTableRecords($order, inOrder: true);
        }

        Livewire::test(ListSolutions::class)->searchTable('Tea House')->assertCountTableRecords(1)->callAction('export_csv')->assertFileDownloaded();
        Livewire::test(ListSolutions::class)->searchTable('Order system')->assertCountTableRecords(1);
        Livewire::test(ListSolutions::class)->filterTable('status', 'designing')->assertCanSeeTableRecords([$waiting])->assertCountTableRecords(1);
        Livewire::test(ListSolutions::class)->filterTable('complexity', 'high')->assertCanSeeTableRecords([$dear])->assertCountTableRecords(1);
        Livewire::test(ListSolutions::class)->assertActionHidden('cost_settings');
        $this->assertSame(['Tea House', '9000000002', 'Tea system', 1, 'Ready'], array_slice(array_values((new SolutionSheet)->row($dear)), 0, 5));
        $this->get("/admin/solutions/{$waiting->id}")->assertOk()->assertSee('Solution for Rice Mill')->assertSee('wire:poll.10s', false);
    }

    public function test_solutions_need_their_own_menu(): void
    {
        $solution = $this->priced();
        $this->signInWith(Menu::Research, Menu::Businesses, Menu::MinimumPrices);

        foreach (['', "/{$solution->id}", '/999999', '/cost-settings'] as $path) {
            $this->get("/admin/solutions{$path}")->assertForbidden();
        }

        Livewire::test(ListBusinesses::class)->assertActionHidden(TestAction::make('solution')->table($this->business));
        $this->signInWith(Menu::Solutions);

        foreach (['999999', 'abc', '99999999999999999999'] as $id) {
            $this->get("/admin/solutions/{$id}")->assertNotFound();
        }
    }

    public function test_a_business_row_opens_the_newest_solution(): void
    {
        $this->signInWith(Menu::Solutions, Menu::Businesses);
        $button = TestAction::make('solution')->table($this->business);

        Livewire::test(ListBusinesses::class)->callAction($button)->assertNoRedirect()->assertNotified('There is no solution for this business yet.');

        $this->priced();
        $this->dossier = $this->newDossier(version: 2);
        $newest = $this->solve();
        $this->assertSame(2, $newest->version);

        Livewire::test(ListBusinesses::class)->callAction($button)->assertRedirect(url("/admin/solutions/{$newest->id}"));
    }
}
