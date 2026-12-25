<?php

namespace Tests\Feature\Solution;

use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\User;
use Modules\Audit\Models\AuditLog;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Filament\Resources\Solutions\Pages\EditCostSettings;
use Modules\Solution\Filament\Resources\Solutions\Pages\ListSolutions;
use Modules\Solution\Models\PricingSetting;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PanelTestCase;

class CostSettingsScreenTest extends PanelTestCase
{
    public function test_the_page_shows_every_setting_with_its_unit(): void
    {
        $this->signInAsSuperAdministrator();
        $page = $this->get('/admin/solutions/cost-settings')->assertOk()->assertSee('count only for new solutions')->assertSee('₹')->assertSee('%');

        foreach (PricingKey::cases() as $key) {
            $page->assertSee($key->label());
        }

        Livewire::test(EditCostSettings::class)->assertFormSet(['server' => '12,000', 'margin' => '40', 'developer_hour' => '400']);
        Livewire::test(ListSolutions::class)->assertActionVisible('cost_settings');
    }

    public function test_rupees_are_stored_as_paise_and_only_changes_are_in_the_audit_log(): void
    {
        $user = $this->signInAsSuperAdministrator();

        Livewire::test(EditCostSettings::class)
            ->fillForm(['developer_hour' => '1,250.50', 'third_party' => '0', 'margin' => '35'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('The cost settings were saved.')
            ->assertFormSet(['developer_hour' => '1,250.50', 'third_party' => '0']);

        $saved = PricingSetting::query()->toBase()->pluck('value', 'key');
        $this->assertEquals([1_250_50, 0, 35, 12_000_00], [$saved['developer_hour'], $saved['third_party'], $saved['margin'], $saved['server']]);
        $this->assertSame(
            [$user->id, $user->id, $user->id],
            AuditLog::query()->where('record_type', 'Pricing setting')->where('action', 'updated')->pluck('user_id')->all(),
        );
    }

    /** @param  array<string, string>  $typed */
    #[DataProvider('wrongSettings')]
    public function test_a_wrong_setting_shows_under_its_own_field(array $typed, string $field, string $message): void
    {
        $this->signInAsSuperAdministrator();

        Livewire::test(EditCostSettings::class)
            ->fillForm($typed)
            ->call('save')
            ->assertHasFormErrors([$field])
            ->assertSee($message)
            ->assertDispatched('form-validation-error');

        $changed = PricingSetting::query()->where('key', $field)->where('value', '!=', PricingKey::from($field)->startingValue());
        $this->assertSame(0, $changed->count());
    }

    /** @return array<string, array{array<string, string>, string, string}> */
    public static function wrongSettings(): array
    {
        return [
            'empty' => [['margin' => ''], 'margin', 'required'],
            'not an amount' => [['server' => 'many'], 'server', 'Write an amount in rupees'],
            'not a whole number' => [['margin' => '40.5'], 'margin', 'Write a whole number'],
            'too high' => [['margin' => '91'], 'margin', 'must be from 0% to 90%'],
            'too low' => [['developer_hour' => '0'], 'developer_hour', 'must be from ₹1'],
            'payments not 100%' => [['milestone_start' => '50'], 'milestone_start', 'must add up to 100%'],
        ];
    }

    public function test_only_a_super_administrator_opens_or_saves_them(): void
    {
        $this->signInWithMenus(...Menu::cases());
        $this->get('/admin/solutions/cost-settings')->assertForbidden();
        Livewire::test(EditCostSettings::class)->assertForbidden();

        $user = $this->signInAsSuperAdministrator();
        $page = Livewire::test(EditCostSettings::class)->fillForm(['margin' => '10']);
        $user->role()->associate(User::factory()->withMenus(Menu::Solutions)->create()->role)->save();
        $page->call('save')->assertForbidden();

        $this->assertSame(0, PricingSetting::query()->where('value', 10)->count());
    }

    public function test_wrong_saved_settings_can_still_be_opened_and_corrected(): void
    {
        PricingSetting::create(['key' => PricingKey::Margin, 'value' => 95]);
        $this->signInAsSuperAdministrator();

        Livewire::test(EditCostSettings::class)
            ->assertFormSet(['margin' => '95'])
            ->fillForm(['margin' => '45'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(45, PricingSetting::query()->where('key', 'margin')->value('value'));
    }
}
