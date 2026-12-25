<?php

namespace Tests\Feature\Leads;

use Livewire\Livewire;
use Modules\Audit\Models\AuditLog;
use Modules\Leads\Actions\ReportBusinessStep;
use Modules\Leads\Actions\UpdateBusiness;
use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Filament\Resources\Businesses\Pages\ListBusinesses;
use Modules\Leads\Models\Business;

class BusinessStatusTest extends LeadsScreenTestCase
{
    public function test_a_status_only_goes_forward_and_every_step_is_recorded(): void
    {
        $business = Business::factory()->create();
        $this->assertSame([BusinessStatus::Added, BusinessStatus::Added], [$business->status, $business->fresh()->status]);

        $this->assertTrue($this->report($business, BusinessStatus::DemoReady));

        foreach ([BusinessStatus::DemoReady, BusinessStatus::NotQualified, BusinessStatus::Qualified, BusinessStatus::SolutionReady] as $late) {
            $this->assertFalse($this->report($business, $late));
        }

        $this->assertSame(BusinessStatus::DemoReady, $business->refresh()->status);
        $entry = AuditLog::query()->where('action', 'updated')->sole();
        $this->assertSame([['status' => 'Added'], ['status' => 'Demo ready']], [$entry->old_values, $entry->new_values]);
        $this->assertNotNull($entry->created_at);
    }

    public function test_a_deleted_business_is_left_alone(): void
    {
        $this->assertFalse(app(ReportBusinessStep::class)->handle(999, BusinessStatus::Qualified));
    }

    public function test_an_edit_with_an_older_copy_keeps_the_new_status(): void
    {
        $old = Business::factory()->create(['mobile' => '9000000001']);
        $this->report($old, BusinessStatus::Qualified);

        app(UpdateBusiness::class)->handle($old, ['business_name' => 'New name', 'mobile' => '9000000001', 'city_village' => 'Pune', 'status' => 'meeting_booked']);

        $this->assertSame(['New name', BusinessStatus::Qualified], [$old->refresh()->business_name, $old->status]);
    }

    public function test_the_command_gives_the_furthest_step_and_can_run_twice(): void
    {
        [$new, $qualified, $further] = Business::factory()->count(3)->create()->all();
        $this->report($further, BusinessStatus::MeetingBooked);
        $this->registerSteps([
            'not_qualified' => [$qualified->id, 999],
            'qualified' => [$qualified->id, $further->id],
        ]);

        $this->artisan('leads:refresh-status')->expectsOutput('Businesses with a new status: 1.')->assertSuccessful();
        $this->artisan('leads:refresh-status')->expectsOutput('Businesses with a new status: 0.')->assertSuccessful();

        $this->assertSame(
            [BusinessStatus::Added, BusinessStatus::Qualified, BusinessStatus::MeetingBooked],
            [$new->refresh()->status, $qualified->refresh()->status, $further->refresh()->status],
        );
    }

    public function test_the_list_shows_and_filters_the_status_and_the_id(): void
    {
        $this->signInAsSuperAdministrator();
        $added = Business::factory()->create(['business_name' => 'Asha']);
        $low = Business::factory()->create(['business_name' => 'Tea']);
        $this->report($low, BusinessStatus::NotQualified);

        Livewire::test(ListBusinesses::class)
            ->assertTableColumnStateSet('code', $low->code, $low)
            ->assertTableColumnFormattedStateSet('status', 'Not qualified', $low)
            ->filterTable('status', 'not_qualified')
            ->assertCanSeeTableRecords([$low])
            ->assertCanNotSeeTableRecords([$added])
            ->resetTableFilters()
            ->searchTable($added->code)
            ->assertCanSeeTableRecords([$added])
            ->assertCanNotSeeTableRecords([$low])
            ->searchTable('tb '.$low->id)
            ->assertCanSeeTableRecords([$low])
            ->searchTable('TB-999999999999999999')->assertCountTableRecords(0)
            ->searchTable('TB-9999999999999999999')->assertCountTableRecords(0)
            ->searchTable(null)
            ->sortTable('code', 'desc')
            ->assertCanSeeTableRecords([$low, $added], inOrder: true);
    }

    public function test_the_export_has_the_id_and_status_and_can_be_uploaded_again(): void
    {
        $this->signInAsSuperAdministrator();
        $business = Business::factory()->create(['business_name' => 'Asha', 'mobile' => '9000000001', 'city_village' => 'Pune']);
        $this->report($business, BusinessStatus::ProposalSent);

        $page = Livewire::test(ListBusinesses::class)->callAction('export_csv')->assertFileDownloaded();
        $csv = base64_decode($page->effects['download']['content']);

        $this->assertStringContainsString('"Business ID","Business name"', $csv);
        $this->assertStringContainsString('Pincode,Status,Active', $csv);
        $this->assertStringContainsString($business->code.',Asha', $csv);
        $this->assertStringContainsString('"Proposal sent"', $csv);
    }

    private function report(Business $business, BusinessStatus $status): bool
    {
        return app(ReportBusinessStep::class)->handle($business->id, $status);
    }

    /**
     * @param  array<string, list<int>>  $steps  status => business ids
     */
    private function registerSteps(array $steps): void
    {
        $source = new class($steps) implements BusinessStepSource
        {
            /** @param  array<string, list<int>>  $steps */
            public function __construct(private readonly array $steps) {}

            public function businessesAt(BusinessStatus $status): array
            {
                return $this->steps[$status->value] ?? [];
            }
        };

        $this->app->instance($source::class, $source);
        $this->app->tag([$source::class], BusinessStepSource::class);
    }
}
