<?php

namespace Tests\Feature\IntentScore;

use Illuminate\Support\Facades\Http;
use Modules\IntentScore\Actions\PullEngagement;
use Modules\IntentScore\Contracts\ProposalBusinesses;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Models\Business;

/** The business of a proposal follows what happens in the portal. */
class BusinessStepTest extends IntentScoreTestCase
{
    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create();
    }

    public function test_sending_opening_high_interest_and_a_meeting_are_reported(): void
    {
        $this->bindProposalModule();
        $opened = $this->eventRow('event-1', ['type' => 'page_opened']);
        Http::fake([
            self::API.'proposals' => Http::response($this->publishedAnswer(), 201),
            self::API.'proposals/*' => Http::sequence()
                ->push($this->engagementAnswer())
                ->push($this->engagementAnswer(['intent_level' => 'HIGH INTENT']))
                ->whenEmpty(Http::response($this->engagementAnswer(['intent_level' => 'HIGH INTENT']))),
            self::API.'events*' => Http::sequence()
                ->push($this->page([$this->eventRow('event-0')], '1-0'))
                ->push($this->page([$opened, $this->eventRow('event-2', ['type' => 'page_opened'])], '2-0'))
                ->push($this->page([$this->bookingRow()], '3-0'))
                ->push($this->page([$this->eventRow('event-3', ['type' => 'page_opened'])], '4-0')),
        ]);

        $this->publish();
        $this->assertStatus(BusinessStatus::ProposalSent);

        $this->pull();
        $this->assertStatus(BusinessStatus::ProposalSent);

        $this->pull();
        $this->assertStatus(BusinessStatus::HighInterest);

        $this->pull();
        $this->assertStatus(BusinessStatus::MeetingBooked);

        $this->pull();
        $this->publish(2);
        $this->assertStatus(BusinessStatus::MeetingBooked);
    }

    public function test_an_opened_page_is_reported(): void
    {
        $this->bindProposalModule();
        $this->sentProposal();
        Http::fake([
            self::API.'events*' => Http::response($this->page([$this->eventRow('event-1', ['type' => 'page_opened'])], '1-0')),
            self::API.'proposals/*' => Http::response($this->engagementAnswer()),
        ]);

        $this->pull();

        $this->assertStatus(BusinessStatus::ProposalOpened);
    }

    public function test_nothing_is_reported_without_the_proposal_module_and_the_command_catches_up(): void
    {
        $sent = $this->sentProposal();
        $sent->events()->create(['portal_event_id' => 'event-1', 'version' => 1, 'type' => EngagementEvent::PAGE_OPENED, 'occurred_at' => now()]);
        Http::fake([self::API.'proposals' => Http::response($this->publishedAnswer())]);

        $this->publish();
        $this->artisan('leads:refresh-status')->expectsOutput('Businesses with a new status: 0.');
        $this->assertStatus(BusinessStatus::Added);

        $this->bindProposalModule();
        $this->artisan('leads:refresh-status')->expectsOutput('Businesses with a new status: 1.');
        $this->assertStatus(BusinessStatus::ProposalOpened);

        $sent->update(['high_interest_announced_at' => now()]);
        $this->artisan('leads:refresh-status');
        $this->assertStatus(BusinessStatus::HighInterest);

        $sent->events()->create(['portal_event_id' => 'event-2', 'version' => 1, 'type' => EngagementEvent::MEETING_BOOKED, 'occurred_at' => now()]);
        $this->artisan('leads:refresh-status');
        $this->assertStatus(BusinessStatus::MeetingBooked);
    }

    private function pull(): void
    {
        app(PullEngagement::class)->handle();
    }

    private function assertStatus(BusinessStatus $status): void
    {
        $this->assertSame($status, $this->business->refresh()->status);
    }

    /** Proposal 7 belongs to the business. */
    private function bindProposalModule(): void
    {
        $this->app->instance(ProposalBusinesses::class, new class($this->business->id) implements ProposalBusinesses
        {
            public function __construct(private readonly int $businessId) {}

            public function businessIds(array $proposalIds): array
            {
                return in_array(7, $proposalIds, true) ? [7 => $this->businessId] : [];
            }
        });
    }
}
