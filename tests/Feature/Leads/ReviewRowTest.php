<?php

namespace Tests\Feature\Leads;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Modules\Leads\Actions\AcceptReviewRow;
use Modules\Leads\Actions\MarkRowAsDuplicate;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Events\BusinessAdded;
use Modules\Leads\Exceptions\RowNotInReview;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportRow;
use Tests\TestCase;

class ReviewRowTest extends TestCase
{
    use BuildsSheets, RefreshDatabase;

    private Business $stored;

    private LeadImportRow $row;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stored = Business::factory()->create(['business_name' => 'Ganesh Traders', 'city_village' => 'Pune']);
        $this->row = $this->import([['Ganesh Trader', '9000000001', 'Pune', 'a@ganesh.in', 'ganesh.in']])->rows()->sole();
    }

    public function test_an_accepted_row_becomes_a_new_business(): void
    {
        Event::fake([BusinessAdded::class]);

        $business = app(AcceptReviewRow::class)->handle($this->row);

        $this->assertTrue($business->isNot($this->stored));
        $this->assertDatabaseHas('businesses', [
            'id' => $business->id, 'business_name' => 'Ganesh Trader', 'mobile' => '9000000001',
            'website_domain' => 'ganesh.in', 'name_key' => 'ganesh trader', 'is_active' => true,
        ]);
        $this->assertSame(ImportRowStatus::Added, $this->row->refresh()->status);
        $this->assertSame([1, 0, 0, 0], $this->counts($this->row->batch));
        Event::assertDispatchedTimes(BusinessAdded::class, 1);
        Event::assertDispatched(fn (BusinessAdded $event): bool => $event->businessId === $business->id);
    }

    public function test_a_row_marked_as_duplicate_is_kept_and_adds_nothing(): void
    {
        Event::fake([BusinessAdded::class]);

        app(MarkRowAsDuplicate::class)->handle($this->row);

        $this->assertSame(ImportRowStatus::Duplicate, $this->row->refresh()->status);
        $this->assertSame($this->stored->id, $this->row->matched_business_id);
        $this->assertSame([0, 1, 0, 0], $this->counts($this->row->batch));
        $this->assertDatabaseCount('businesses', 1);
        Event::assertNotDispatched(BusinessAdded::class);
    }

    public function test_a_row_can_be_decided_only_once(): void
    {
        $old = LeadImportRow::query()->find($this->row->id);
        app(AcceptReviewRow::class)->handle($this->row);

        foreach ([AcceptReviewRow::class, MarkRowAsDuplicate::class] as $action) {
            try {
                app($action)->handle($old);
                $this->fail('The row was decided twice.');
            } catch (RowNotInReview $error) {
                $this->assertSame('This row is not waiting for review any more.', $error->getMessage());
            }
        }

        $this->assertDatabaseCount('businesses', 2);
        $this->assertSame([1, 0, 0, 0], $this->counts($this->row->batch));
    }

    public function test_a_row_stays_in_review_when_its_mobile_was_added_meanwhile(): void
    {
        Business::factory()->create(['business_name' => 'Om Sai', 'mobile' => '9000000001']);

        try {
            app(AcceptReviewRow::class)->handle($this->row);
            $this->fail('A duplicate was added.');
        } catch (ValidationException $error) {
            $this->assertSame(['mobile' => ['Same mobile number as "Om Sai".']], $error->errors());
        }

        $this->assertSame(ImportRowStatus::Review, $this->row->refresh()->status);
        $this->assertSame([0, 0, 1, 0], $this->counts($this->row->batch));
    }
}
