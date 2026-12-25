<?php

namespace Tests\Feature\Leads;

use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Leads\Actions\AcceptReviewRow;
use Modules\Leads\Actions\MarkRowAsDuplicate;
use Modules\Leads\Filament\Resources\Businesses\Pages\EditBusiness;
use Modules\Leads\Filament\Resources\Businesses\RelationManagers\SourcesRelationManager;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;

class BusinessSourcesTest extends LeadsScreenTestCase
{
    use BuildsSheets;

    public function test_a_business_keeps_its_first_upload_and_every_duplicate(): void
    {
        $first = $this->import([['Asha Dairy', '9000000001', 'Pune'], ['Asha Milk', '9000000001', 'Goa']], 'first.xlsx');
        $second = $this->import([['Om Sai', '9000000002', 'Agra'], ['Asha', '9000000001', 'Pune']], 'second.xlsx');
        $asha = Business::query()->firstWhere('mobile', '9000000001');

        $this->assertTrue($asha->sourceUpload->is($first));
        $this->assertSame(2, $asha->source_row_number);
        $this->assertSame([[$first->id, 3], [$second->id, 3]], $this->sources($asha));
        $this->assertSame([], $this->sources(Business::query()->firstWhere('mobile', '9000000002')));
    }

    public function test_a_row_marked_by_a_person_becomes_a_source_and_an_accepted_one_does_not(): void
    {
        $stored = Business::factory()->create(['business_name' => 'Ganesh Traders', 'city_village' => 'Pune']);
        $upload = $this->import([['Ganesh Trader', '9000000001', 'Pune'], ['Ganesh Tradrs', '9000000002', 'Pune']]);
        [$same, $other] = $upload->rows()->orderBy('row_number')->get()->all();
        LeadImportRow::query()->whereKey($other->id)->update(['matched_business_id' => $stored->id, 'matched_row_number' => null]);

        app(MarkRowAsDuplicate::class)->handle($same);
        $added = app(AcceptReviewRow::class)->handle($other);

        $this->assertSame([[$upload->id, 2]], $this->sources($stored));
        $this->assertSame([$upload->id, 3], [$added->source_upload_id, $added->source_row_number]);
        $this->assertSame([], $this->sources($added));
    }

    /** Row 3 is certainly row 2, row 4 is perhaps row 2 and row 5 is certainly row 4. Row 2 is perhaps the stored one. */
    public function test_rows_that_matched_a_waiting_row_get_its_business_when_it_is_decided(): void
    {
        $upload = $this->uploadThatMatchesItself();
        $this->assertSame([2 => null, 3 => 2, 4 => 2, 5 => 4], $this->matchedRows($upload));

        $added = app(AcceptReviewRow::class)->handle($this->row($upload, 2));

        $this->assertSame([[$upload->id, 3]], $this->sources($added));
        $this->assertSame([$added->id, null], [$this->row($upload, 4)->matched_business_id, $this->row($upload, 5)->matched_business_id]);

        app(MarkRowAsDuplicate::class)->handle($this->row($upload, 4));
        $this->assertSame([[$upload->id, 3], [$upload->id, 4], [$upload->id, 5]], $this->sources($added));
    }

    public function test_the_order_of_the_decisions_does_not_matter(): void
    {
        $upload = $this->uploadThatMatchesItself();
        $stored = Business::query()->sole();

        app(MarkRowAsDuplicate::class)->handle($this->row($upload, 4));
        $this->assertSame([], $this->sources($stored));

        app(MarkRowAsDuplicate::class)->handle($this->row($upload, 2));
        $this->assertSame([[$upload->id, 2], [$upload->id, 3], [$upload->id, 4], [$upload->id, 5]], $this->sources($stored));
    }

    public function test_the_edit_page_shows_the_sources_without_any_button(): void
    {
        $this->signInAsSuperAdministrator();
        $this->import([['Asha Dairy', '9000000001', 'Pune']], '<b>first.xlsx');
        $second = $this->import([['Asha', '9000000001', 'Pune']], 'second.xlsx');
        $asha = Business::query()->sole();
        $row = $asha->duplicateRows()->sole();

        $this->get("/admin/businesses/{$asha->id}/edit")->assertOk()->assertSee($asha->code)->assertSee('second.xlsx')
            ->assertSee('Sources')->assertDontSee('<b>first', false);
        $this->get('/admin/businesses/create')->assertOk()->assertDontSee('Business ID')->assertDontSee('Sources');

        Livewire::test(SourcesRelationManager::class, ['ownerRecord' => $asha, 'pageClass' => EditBusiness::class])
            ->assertCanSeeTableRecords([$row])
            ->assertSee('from <b>first.xlsx, row 2')
            ->assertSee('Same mobile number as')
            ->assertSeeHtml("/admin/uploads/{$second->id}")
            ->assertTableActionDoesNotExist('edit')
            ->assertTableActionDoesNotExist('delete');

        $byHand = Business::factory()->create();
        Livewire::test(SourcesRelationManager::class, ['ownerRecord' => $byHand, 'pageClass' => EditBusiness::class])
            ->assertSee('not from a known upload')
            ->assertSee('No other upload had this business');
    }

    public function test_the_sources_need_the_businesses_menu(): void
    {
        $business = Business::factory()->create();

        $this->signInWithMenus(Menu::Research);
        $this->assertFalse(SourcesRelationManager::canViewForRecord($business, EditBusiness::class));

        $this->signInWithMenus(Menu::Businesses);
        $this->assertTrue(SourcesRelationManager::canViewForRecord($business, EditBusiness::class));
    }

    private function uploadThatMatchesItself(): LeadImportBatch
    {
        Business::factory()->create(['business_name' => 'Ganesh Traders', 'city_village' => 'Pune']);
        $upload = $this->import([
            ['Ganesh Tradersab', '9000000001', 'Pune'],
            ['Something else', '9000000001', 'Goa'],
            ['Ganesh Tradersabc', '9000000002', 'Pune'],
            ['Another one', '9000000002', 'Goa'],
        ]);
        $this->assertSame([0, 2, 2, 0], $this->counts($upload));

        return $upload;
    }

    private function row(LeadImportBatch $upload, int $number): LeadImportRow
    {
        return $upload->rows()->where('row_number', $number)->sole();
    }

    /**
     * @return array<int, int|null> row number => row number it matched
     */
    private function matchedRows(LeadImportBatch $upload): array
    {
        return $upload->rows()->orderBy('row_number')->pluck('matched_row_number', 'row_number')->all();
    }

    /**
     * @return list<array{int, int}> upload id and row number
     */
    private function sources(Business $business): array
    {
        return $business->duplicateRows()->orderBy('id')->get()
            ->map(fn (LeadImportRow $row): array => [$row->lead_import_batch_id, $row->row_number])->all();
    }
}
