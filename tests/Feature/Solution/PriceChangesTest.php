<?php

namespace Tests\Feature\Solution;

use Illuminate\Validation\ValidationException;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Models\AuditLog;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Solution\Actions\OverridePrice;
use Modules\Solution\Actions\SavePricingSettings;
use Modules\Solution\Enums\CalculationKind;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Models\PriceCalculation;
use Modules\Solution\Models\PricingSetting;
use Modules\Solution\Models\Solution;
use Modules\Solution\Services\ClientView;
use PHPUnit\Framework\Attributes\DataProvider;

class PriceChangesTest extends SolutionTestCase
{
    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrator = User::factory()->superAdministrator()->create();
        $this->actingAs($this->administrator);
    }

    public function test_an_administrator_sets_a_price_and_the_old_one_stays_in_the_history(): void
    {
        $solution = $this->pricedSolution();
        $old = $solution->currentPrice->price_paise;

        $this->override($solution, 250_500_00, ' Old customer ');

        $new = $solution->refresh()->currentPrice;
        $this->assertSame([CalculationKind::Override, 250_500_00, $old], [$new->kind, $new->price_paise, $new->old_price_paise]);
        $this->assertSame([$this->administrator->id, 'Old customer'], [$new->user_id, $new->reason]);
        $this->assertSame(250_500_00, array_sum(array_column($new->milestones, 'amount_paise')));
        $this->assertGreaterThanOrEqual($new->minimum_price_paise, $new->negotiation_low_paise);
        $this->assertSame($new->price_paise - $new->cost_paise, $new->gross_margin_paise);
        $this->assertSame(2, PriceCalculation::count());
        $this->assertSame(250_500_00, $this->app->make(ClientView::class)->forSolution($solution->id)->pricePaise);

        $log = AuditLog::query()->where('action', AuditAction::PriceChanged)->sole();
        $this->assertSame([$this->administrator->id, 'Solution', $solution->id], [$log->user_id, $log->record_type, $log->record_id]);
        $this->assertSame(['price_paise' => $old], $log->old_values);
        $this->assertEquals(['price_paise' => 250_500_00, 'reason' => 'Old customer'], $log->new_values);
    }

    #[DataProvider('wrongOverrides')]
    public function test_a_wrong_override_is_refused_with_a_message(int $price, string $reason, string $field, string $message): void
    {
        $solution = $this->pricedSolution();

        try {
            $this->override($solution, $price, $reason);
            $this->fail('The price was accepted.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString($message, $exception->errors()[$field][0]);
        }

        $this->assertSame(1, PriceCalculation::count());
        $this->assertSame(0, AuditLog::query()->where('action', AuditAction::PriceChanged)->count());
    }

    /** @return array<string, array{int, string, string, string}> */
    public static function wrongOverrides(): array
    {
        return [
            'one rupee below the minimum' => [199_999_00, 'Discount', 'price', 'cannot be below the minimum price of ₹2,00,000'],
            'negative' => [-1, 'Discount', 'price', 'cannot be below'],
            'with paise' => [250_000_50, 'Discount', 'price', 'whole rupees'],
            'too large' => [1_000_000_000_100, 'More', 'price', 'too large'],
            'no reason' => [250_000_00, '  ', 'reason', 'Write the reason'],
        ];
    }

    public function test_a_minimum_price_that_was_raised_later_counts_for_an_override(): void
    {
        $minimum = $this->minimumPrice();
        $solution = $this->solve();
        $minimum->update(['minimum_price_paise' => 300_000_00]);

        $this->assertThrows(fn () => $this->override($solution, 250_000_00, 'Discount'), ValidationException::class);

        $minimum->update(['is_active' => false]);
        $this->assertThrows(fn () => $this->override($solution, 199_000_00, 'Discount'), ValidationException::class);
        $this->assertSame(200_000_00, $this->override($solution, 200_000_00, 'Discount')->price_paise);
    }

    public function test_only_a_super_administrator_can_change_prices_and_settings(): void
    {
        $solution = $this->pricedSolution();
        $users = [
            User::factory()->withMenus(...Menu::cases())->create(),
            User::factory()->superAdministrator()->inactive()->create(),
        ];

        foreach ($users as $user) {
            $this->assertThrows(
                fn () => $this->app->make(OverridePrice::class)->handle($user, $solution->id, 250_000_00, 'Discount'),
                ActionRefused::class,
            );
            $this->assertThrows(
                fn () => $this->app->make(SavePricingSettings::class)->handle($user, ['margin' => 10]),
                ActionRefused::class,
            );
        }

        $this->assertSame(1, PriceCalculation::count());
    }

    public function test_a_solution_without_a_price_cannot_be_overridden(): void
    {
        $solution = $this->solve();

        $this->assertThrows(fn () => $this->override($solution, 250_000_00, 'Discount'), ActionRefused::class);
    }

    public function test_changed_settings_count_for_the_next_solution_only(): void
    {
        $this->minimumPrice('CRM', 1_000);
        $first = $this->solve();

        $this->app->make(SavePricingSettings::class)->handle($this->administrator, ['margin' => 0, 'server' => 0]);
        $this->dossier = $this->newDossier(version: 2);
        $second = $this->solve();

        $this->assertSame([135_000_00, 40], [$first->currentPrice->price_paise, $first->currentPrice->settings['margin']]);
        // 58,000 x 1.10 x 1.05 = 66,990
        $this->assertSame([67_000_00, 0], [$second->currentPrice->price_paise, $second->currentPrice->settings['margin']]);
        $log = AuditLog::query()->where('record_name', PricingKey::Server->label())->sole();
        $this->assertSame([['value_paise' => 12_000_00], ['value_paise' => 0]], [$log->old_values, $log->new_values]);
    }

    /** @param  array<string, mixed>  $changes */
    #[DataProvider('wrongSettings')]
    public function test_wrong_settings_are_not_saved(array $changes, string $field): void
    {
        try {
            $this->app->make(SavePricingSettings::class)->handle($this->administrator, $changes);
            $this->fail('The settings were accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }

        $this->assertSame(0, PricingSetting::query()->where('value', 91)->count());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function wrongSettings(): array
    {
        return [
            'too high' => [['margin' => 91], 'margin'],
            'not a whole number' => [['margin' => 12.5], 'margin'],
            'payments not 100%' => [['milestone_start' => 91], 'milestone_start'],
            'unknown' => [['is_super' => 91], 'is_super'],
        ];
    }

    public function test_the_seeder_adds_missing_settings_and_keeps_changed_ones(): void
    {
        PricingSetting::create(['key' => PricingKey::Margin, 'value' => 55]);

        $this->seed();
        $this->seed();

        $this->assertSame(count(PricingKey::cases()), PricingSetting::count());
        $this->assertSame(55, PricingSetting::query()->where('key', 'margin')->value('value'));
    }

    private function pricedSolution(): Solution
    {
        $this->minimumPrice();

        return $this->solve();
    }

    private function override(Solution $solution, int $pricePaise, string $reason): PriceCalculation
    {
        return $this->app->make(OverridePrice::class)->handle($this->administrator, $solution->id, $pricePaise, $reason);
    }
}
