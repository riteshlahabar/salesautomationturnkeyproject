<?php

namespace Tests\Feature\Leads;

use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Access\Menus\Menu;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Filament\Resources\Uploads\Pages\ListUploadRows;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;

class ReviewScreenTest extends LeadsScreenTestCase
{
    use BuildsSheets;

    private Business $stored;

    private LeadImportBatch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stored = Business::factory()->create(['business_name' => 'Ganesh Traders', 'mobile' => '9000000009', 'city_village' => 'Pune']);
        $this->batch = $this->import([
            ['Ganesh Trader', '9000000001', 'Pune'],
            ['Same', '9000000009', 'Goa'],
            ['<script>alert(1)</script>', '12', 'Goa'],
        ]);
    }

    private function row(ImportRowStatus $status): LeadImportRow
    {
        return $this->batch->rows()->where('status', $status)->sole();
    }

    private function decide(string $action, LeadImportRow $row): Testable
    {
        return Livewire::test(ListUploadRows::class, ['record' => $this->batch->id])->callAction(TestAction::make($action)->table($row));
    }

    public function test_the_rows_show_their_reason_and_matched_business(): void
    {
        $this->signInAsSuperAdministrator();
        $other = LeadImportRow::factory()->create();

        $page = Livewire::test(ListUploadRows::class, ['record' => $this->batch->id])
            ->assertCountTableRecords(3)
            ->assertCanNotSeeTableRecords([$other])
            ->assertSee('Same mobile number as "Ganesh Traders".')
            ->assertSee('Enter one 10-digit Indian mobile number')
            ->assertSee("/admin/businesses/{$this->stored->id}/edit")
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
        $page->filterTable('status', ImportRowStatus::Review->value)->assertCountTableRecords(1);
        $page->callAction('export_csv')->assertFileDownloaded();
        $this->get('/admin/uploads')->assertOk()->assertSee('leads.xlsx');
    }

    public function test_a_row_is_added_as_new(): void
    {
        $user = $this->signInAsSuperAdministrator();

        $this->decide('add_as_new', $this->row(ImportRowStatus::Review))->assertNotified('The business was added.')->assertSee('1 added');

        $this->assertDatabaseHas('businesses', ['business_name' => 'Ganesh Trader', 'mobile' => '9000000001']);
        $this->assertSame([1, 1, 0, 1], $this->counts($this->batch));
        $this->assertSame([['updated', 'Row 2 of leads.xlsx: Ganesh Trader', $user->auditName()]], $this->audit('Uploaded row'));
        $this->assertSame(['created', 'Ganesh Trader', $user->auditName()], $this->audit('Business')[0]);
    }

    public function test_a_row_is_marked_as_duplicate(): void
    {
        $this->signInAsSuperAdministrator();

        $this->decide('mark_duplicate', $this->row(ImportRowStatus::Review))->assertNotified('The row was marked as duplicate.');

        $this->assertDatabaseCount('businesses', 1);
        $this->assertSame([0, 2, 0, 1], $this->counts($this->batch));
        $this->assertCount(1, $this->audit('Uploaded row'));
    }

    public function test_a_row_that_became_a_duplicate_stays_and_says_why(): void
    {
        $this->signInAsSuperAdministrator();
        Business::factory()->create(['business_name' => '<i>Om</i>', 'mobile' => '9000000001']);

        $this->decide('add_as_new', $this->row(ImportRowStatus::Review))->assertNotified('Nothing was changed.')->assertDontSee('<i>Om</i>', false);

        $this->assertSame([0, 1, 1, 1], $this->counts($this->batch));
    }

    public function test_only_rows_in_review_of_this_upload_can_be_decided(): void
    {
        $this->signInAsSuperAdministrator();
        $page = Livewire::test(ListUploadRows::class, ['record' => $this->batch->id]);

        foreach ([ImportRowStatus::Duplicate, ImportRowStatus::Invalid] as $status) {
            $page->assertActionHidden(TestAction::make('add_as_new')->table($this->row($status)))
                ->assertActionHidden(TestAction::make('mark_duplicate')->table($this->row($status)));
        }

        $other = LeadImportRow::factory()->create();
        $page->call('mountAction', 'add_as_new', [], ['table' => true, 'recordKey' => (string) $other->id])->call('callMountedAction');
        $this->assertSame(ImportRowStatus::Review, $other->refresh()->status);
    }

    public function test_reviewing_is_refused_once_the_menu_is_taken_away(): void
    {
        $user = $this->signInWithMenus(Menu::Businesses);
        $row = $this->row(ImportRowStatus::Review);
        $page = Livewire::test(ListUploadRows::class, ['record' => $this->batch->id])->mountAction(TestAction::make('add_as_new')->table($row));
        $user->role->update(['menus' => [Menu::Services->value]]);

        $page->call('callMountedAction')->assertForbidden();

        $this->assertSame(ImportRowStatus::Review, $row->refresh()->status);
        $this->assertFalse($user->fresh()->can('update', $row));
    }
}
