<?php

namespace Tests\Feature\Solution;

use LogicException;
use Modules\Access\Models\User;
use Modules\Audit\Models\AuditLog;
use Modules\Catalogue\Enums\Readiness;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Actions\ChooseMinimumPrice;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\PriceCalculation;

class PriceTest extends SolutionTestCase
{
    /** 100 x 400 + 20 x 350 + 20 x 300 + 10 x 500 = 58,000 rupees, and 12,000 for the server. */
    private const int COST_PAISE = 70_000_00;

    public function test_the_calculation_is_saved_with_everything_it_came_from(): void
    {
        $minimum = $this->minimumPrice('CRM / ERP', 50_000);

        $price = $this->solve(['minimum_prices' => ["P{$minimum->id}"]])->currentPrice;

        // 70,000 / 0.6 x 1.10 x 1.05 = 1,34,750, rounded up.
        $this->assertSame([self::COST_PAISE, 135_000_00], [$price->cost_paise, $price->price_paise]);
        $this->assertSame([129_000_00, 122_000_00], [$price->target_close_paise, $price->negotiation_low_paise]);
        $this->assertSame([65_000_00, 4814], [$price->gross_margin_paise, $price->gross_margin_basis_points]);
        $this->assertSame([$minimum->id, 50_000_00], [$price->minimum_price_id, $price->minimum_price_paise]);
        $this->assertSame(['role' => 'developer', 'hours' => 100, 'cost_paise' => 40_000_00], $price->cost_parts['roles'][0]);
        $this->assertSame(40, $price->settings['margin']);
        $this->assertStringContainsString('business impact medium', implode(' ', $price->assumptions));
        $this->assertStringContainsString('"CRM / ERP", ₹50,000', implode(' ', $price->assumptions));
    }

    public function test_the_impact_comes_from_the_research_score(): void
    {
        $this->minimumPrice('CRM', 1_000);
        $this->dossier = $this->newDossier(version: 2, potential: 90);

        // 70,000 / 0.6 x 1.10 x 1.15 = 1,47,583
        $this->assertSame(148_000_00, $this->solve()->currentPrice->price_paise);
    }

    public function test_the_price_is_never_below_the_highest_matching_minimum(): void
    {
        $crm = $this->minimumPrice('CRM / ERP', 200_000);
        $bespoke = $this->minimumPrice('Business automation / bespoke platform', 400_000);

        $price = $this->solve(['minimum_prices' => ["P{$crm->id}", "P{$bespoke->id}"]])->currentPrice;

        $this->assertSame([400_000_00, 400_000_00, 400_000_00], [$price->price_paise, $price->target_close_paise, $price->negotiation_low_paise]);
        $this->assertSame(400_000_00, array_sum(array_column($price->milestones, 'amount_paise')));
    }

    public function test_the_ai_cannot_pull_the_price_down_with_a_cheaper_row(): void
    {
        $website = $this->minimumPrice('Website', 25_000);
        $crm = $this->minimumPrice('CRM / ERP', 200_000);

        $price = $this->solve(['minimum_prices' => ["P{$website->id}"]])->currentPrice;

        $this->assertSame([$crm->id, 200_000_00], [$price->minimum_price_id, $price->price_paise]);
        $this->assertStringContainsString('needs a higher minimum price than "Website"', implode(' ', $price->assumptions));
    }

    public function test_without_a_suggestion_the_highest_of_the_same_kind_is_used(): void
    {
        $this->minimumPrice('Enterprise website', 900_000);
        $this->minimumPrice('Android + backend', 80_000);
        $highest = $this->minimumPrice('Android + web + iOS + backend', 250_000);
        $android = $this->opportunity(OpportunityCategory::AndroidApp);

        $price = $this->solve(['needs' => [$this->need(['opportunities' => ["O{$android->id}"]])]])->currentPrice;

        $this->assertSame($highest->id, $price->minimum_price_id);
    }

    public function test_optional_modules_have_their_own_price_and_do_not_raise_the_main_one(): void
    {
        $this->minimumPrice('CRM', 1_000);
        $main = $this->module(['integrations' => [['name' => 'WhatsApp', 'component' => '']]]);
        $hours = ['developer' => 10, 'designer' => 0, 'tester' => 0, 'project_manager' => 0];

        $solution = $this->solve([
            'modules' => [$main],
            'optional_modules' => [
                $this->optionalModule(['hours' => $hours, 'integrations' => [['name' => 'whatsapp', 'component' => ''], ['name' => 'Maps', 'component' => '']]]),
                $this->optionalModule(['name' => 'Free', 'hours' => array_map(fn (): int => 0, $hours)]),
            ],
        ]);

        $this->assertSame(['Order management', 'Festival offers'], $solution->modules->pluck('name')->all());
        $this->assertSame(self::COST_PAISE + 5_000_00, $solution->currentPrice->cost_paise);
        // 4,000 for the developer and 5,000 for Maps; WhatsApp is already paid. 9,000 / 0.6 x 1.10 x 1.05 = 17,325
        $this->assertSame([[
            'module_id' => $solution->modules[1]->id, 'cost_paise' => 9_000_00, 'minimum_price_paise' => 0, 'price_paise' => 18_000_00,
        ]], $solution->currentPrice->optional_modules);
    }

    public function test_an_optional_module_that_is_a_solution_of_its_own_keeps_its_minimum_price(): void
    {
        $this->minimumPrice('CRM', 1_000);
        $this->minimumPrice('Android + backend', 80_000);
        $shop = $this->minimumPrice('E-commerce website', 50_000);
        $android = $this->opportunity(OpportunityCategory::AndroidApp);

        $solution = $this->solve([
            'needs' => [$this->need(), $this->need(['id' => 'N2', 'opportunities' => ["O{$android->id}"]])],
            'optional_modules' => [
                $this->optionalModule(['name' => 'Customer app', 'needs' => ['N2']]),
                $this->optionalModule(['name' => 'Online shop', 'minimum_prices' => ["P{$shop->id}"]]),
                $this->optionalModule(['name' => 'Small addition']),
            ],
        ]);

        $this->assertSame([80_000_00, 50_000_00, 0], array_column($solution->currentPrice->optional_modules, 'minimum_price_paise'));
        $this->assertSame(1_000_00, $solution->currentPrice->minimum_price_paise);
    }

    public function test_a_person_chooses_the_minimum_when_none_fits(): void
    {
        $this->catalogueComponent(Readiness::ProductionReady);
        $solution = $this->solve();
        $this->assertSame(SolutionStatus::NeedsPerson, $solution->status);
        $minimum = $this->minimumPrice('Dairy system', 300_000);
        $administrator = User::factory()->superAdministrator()->create();

        $this->qualify();
        $this->assertSame(SolutionStatus::NeedsPerson, $solution->refresh()->status);

        $this->assertThrows(
            fn () => $this->app->make(ChooseMinimumPrice::class)->handle(User::factory()->create(), $solution->id, $minimum),
            ActionRefused::class,
        );
        $solution = $this->app->make(ChooseMinimumPrice::class)->handle($administrator, $solution->id, $minimum);

        $this->assertSame([SolutionStatus::Ready, 300_000_00], [$solution->status, $solution->currentPrice->price_paise]);
        $this->assertNotNull($solution->announced_at);
        $this->assertCount(1, $this->ai->requests);
        $this->assertSame(['minimum_price' => 'Dairy system'], AuditLog::query()->where(['action' => 'updated', 'record_type' => 'Solution'])->sole()->new_values);
        $this->assertThrows(
            fn () => $this->app->make(ChooseMinimumPrice::class)->handle($administrator, $solution->id, $minimum),
            ActionRefused::class,
        );
    }

    public function test_the_history_cannot_be_changed(): void
    {
        $this->minimumPrice();
        $this->solve();
        $price = PriceCalculation::sole();

        $this->assertThrows(fn () => $price->update(['price_paise' => 1]), LogicException::class);
        $this->assertThrows(fn () => $price->delete(), LogicException::class);
    }
}
