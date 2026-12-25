<?php

namespace Tests\Feature\Leads;

use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Audit\Models\AuditLog;
use Modules\Leads\Contracts\BusinessUsage;
use Modules\Leads\Events\BusinessAdded;
use Modules\Leads\Filament\Resources\Businesses\Pages\CreateBusinessPage;
use Modules\Leads\Filament\Resources\Businesses\Pages\EditBusiness;
use Modules\Leads\Filament\Resources\Businesses\Pages\ListBusinesses;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Support\BusinessFields;

class BusinessScreensTest extends LeadsScreenTestCase
{
    private const array ALL = [
        'business_name' => 'Asha Dairy', 'contact_person' => 'Asha', 'mobile' => '+91 90000 00001', 'email' => 'Info@Asha.in',
        'website' => 'www.asha.in', 'business_type' => 'Dairy', 'address' => '1 Main Road', 'area_locality' => 'Baner',
        'city_village' => 'Pune', 'landmark' => 'Temple', 'district' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411 045',
    ];

    public function test_a_business_is_added_and_edited_with_the_13_fields(): void
    {
        $this->signInAsSuperAdministrator();
        Event::fake([BusinessAdded::class]);

        $this->assertSame(BusinessFields::keys(), array_keys(self::ALL));
        Livewire::test(CreateBusinessPage::class)->fillForm(self::ALL)->call('create')->assertHasNoFormErrors();

        $business = Business::query()->sole();
        $this->assertSame(
            ['mobile' => '9000000001', 'email' => 'info@asha.in', 'website' => 'https://www.asha.in', 'pincode' => '411045', 'landmark' => 'Temple'],
            $business->only(['mobile', 'email', 'website', 'pincode', 'landmark']),
        );
        Event::assertDispatchedTimes(BusinessAdded::class, 1);

        Livewire::test(EditBusiness::class, ['record' => $business->id])
            ->assertFormSet(['contact_person' => 'Asha'])
            ->fillForm(['business_name' => 'Asha Milk', 'contact_person' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['Asha Milk', null], [$business->refresh()->business_name, $business->contact_person]);
    }

    public function test_wrong_values_show_the_message_of_the_field(): void
    {
        $this->signInAsSuperAdministrator();

        Livewire::test(CreateBusinessPage::class)
            ->fillForm(['email' => 'nobody', 'website' => 'no website', 'pincode' => '12'])
            ->call('create')
            ->assertHasFormErrors(['business_name', 'mobile', 'city_village', 'email', 'website', 'pincode'])
            ->assertSee('Enter the business name.')
            ->assertSee('Enter the mobile number.')
            ->assertSee('Enter the city or village.')
            ->assertSee('Enter a 6-digit pincode.')
            ->fillForm(['mobile' => '12345'])
            ->call('create')
            ->assertSee('Enter one 10-digit Indian mobile number');

        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_a_duplicate_is_refused_on_the_right_field_and_the_form_can_be_corrected(): void
    {
        $this->signInAsSuperAdministrator();
        $stored = Business::factory()->create(['business_name' => '<b>Om</b>', 'mobile' => '9000000001']);

        $page = Livewire::test(CreateBusinessPage::class)
            ->fillForm(['business_name' => 'New', 'mobile' => '09000000001', 'city_village' => 'Pune'])
            ->call('create')
            ->assertHasFormErrors(['mobile'])
            ->assertHasNoFormErrors(['business_name'])
            ->assertDispatched('form-validation-error')
            ->assertSee('Same mobile number as')
            ->assertDontSee('<b>Om</b>', false);
        $page->fillForm(['mobile' => '9000000002'])->call('create')->assertHasNoFormErrors();

        Livewire::test(EditBusiness::class, ['record' => Business::query()->firstWhere('mobile', '9000000002')->id])
            ->fillForm(['mobile' => $stored->mobile])
            ->call('save')
            ->assertHasFormErrors(['mobile']);
    }

    public function test_the_list_is_searched_filtered_sorted_and_paged_by_the_server(): void
    {
        $this->signInAsSuperAdministrator();
        Business::factory()->count(26)->sequence(fn ($row): array => ['business_name' => sprintf('Shop %02d', $row->index)])
            ->create(['city_village' => 'Nashik', 'business_type' => 'Shop']);
        $pune = Business::factory()->create(['business_name' => '100% Milk', 'city_village' => 'Pune', 'business_type' => 'Dairy', 'state' => 'Goa']);
        $small = Business::factory()->inactive()->create(['business_name' => 'Tea', 'city_village' => 'pune']);

        Livewire::test(ListBusinesses::class)
            ->assertCountTableRecords(28)
            ->sortTable('business_name')
            ->assertCanSeeTableRecords([$pune])
            ->assertCanNotSeeTableRecords([$small])
            ->searchTable('100%')->assertCountTableRecords(1)
            ->searchTable($pune->mobile)->assertCountTableRecords(1)
            ->searchTable(null)
            ->filterTable('city_village', 'Pune')->assertCanSeeTableRecords([$pune, $small])->assertCountTableRecords(2)
            ->filterTable('is_active', false)->assertCountTableRecords(1)
            ->resetTableFilters()
            ->filterTable('business_type', 'Dairy')->assertCountTableRecords(1)
            ->resetTableFilters()
            ->filterTable('state', 'Goa')->assertCountTableRecords(1);
    }

    public function test_the_list_exports_what_is_filtered(): void
    {
        $this->signInAsSuperAdministrator();
        Business::factory()->create(['business_name' => 'Asha', 'city_village' => 'Pune']);
        Business::factory()->create(['business_name' => 'Tea', 'city_village' => 'Goa']);

        $page = Livewire::test(ListBusinesses::class)->searchTable('Asha')->callAction('export_csv')->assertFileDownloaded();
        $csv = base64_decode($page->effects['download']['content']);

        $this->assertStringContainsString('"Business name","Contact person",Mobile', $csv);
        $this->assertStringContainsString('Asha', $csv);
        $this->assertStringNotContainsString('Tea', $csv);

        foreach (['export_xlsx', 'export_xls'] as $export) {
            Livewire::test(ListBusinesses::class)->callAction($export)->assertFileDownloaded();
        }
    }

    public function test_switch_and_delete_are_recorded_and_a_used_business_stays(): void
    {
        $user = $this->signInAsSuperAdministrator();
        $free = Business::factory()->create(['business_name' => 'Free']);

        $this->switchActive(ListBusinesses::class, $free, false);
        $this->assertFalse($free->refresh()->is_active);
        $this->deleteFromList(ListBusinesses::class, $free);
        $this->assertModelMissing($free);

        $this->assertSame(
            [['deleted', 'Free', $user->auditName()], ['switched_off', 'Free', $user->auditName()], ['created', 'Free', $user->auditName()]],
            $this->audit('Business'),
        );
        $this->assertArrayNotHasKey('name_key', AuditLog::query()->firstWhere('action', 'deleted')->old_values);

        $this->app->tag([UsedByProposal::class], BusinessUsage::class);
        $used = Business::factory()->create();
        $this->deleteFromList(ListBusinesses::class, $used)
            ->assertNotified('This business is used in 2 proposals, so it cannot be deleted. Switch it off instead.');
        $this->assertModelExists($used);
    }

    public function test_every_part_needs_the_businesses_menu(): void
    {
        $business = Business::factory()->create();
        $batch = LeadImportBatch::factory()->create();
        $this->signInWithMenus(Menu::Research, Menu::Services);

        foreach (['businesses', 'businesses/create', "businesses/{$business->id}/edit", 'uploads', "uploads/{$batch->id}"] as $path) {
            $this->get('/admin/'.$path)->assertForbidden();
        }

        Livewire::test(ListBusinesses::class)->assertForbidden();
        Livewire::test(CreateBusinessPage::class)->assertForbidden();
    }

    public function test_required_fields_have_a_star(): void
    {
        $this->signInAsSuperAdministrator();

        $html = $this->get('/admin/businesses/create')->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'class="fi-fo-field-label-required-mark"'));
    }
}
