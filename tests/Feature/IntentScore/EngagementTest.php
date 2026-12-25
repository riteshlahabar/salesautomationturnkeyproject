<?php

namespace Tests\Feature\IntentScore;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Modules\IntentScore\Actions\PullEngagement;
use Modules\IntentScore\Enums\IntentLevel;
use Modules\IntentScore\Events\HighInterestReached;
use Modules\IntentScore\Events\MeetingBooked;
use Modules\IntentScore\Exceptions\PortalUnavailable;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\SentProposal;
use RuntimeException;

class EngagementTest extends IntentScoreTestCase
{
    public function test_the_numbers_of_a_proposal_with_new_events_are_saved(): void
    {
        $this->sentProposal();
        $this->sentProposal(8);
        $this->portal([$this->eventRow('event-1')], $this->engagementAnswer(['bookings' => [['name' => 'Asha', 'whatsapp' => '1', 'starts_at' => null]]]));

        app(PullEngagement::class)->handle();

        $sent = SentProposal::firstWhere('proposal_id', 7);
        $this->assertSame([30, IntentLevel::Interested, 3, 1, 95, ['pricing' => 16], 2, 1], [
            $sent->intent_score, $sent->intent_level, $sent->visits, $sent->repeat_visits, $sent->active_seconds,
            $sent->section_seconds, $sent->cta_clicks, $sent->bookings,
        ]);
        $this->assertSame('2026-12-23 03:31:00', $sent->last_activity_at->toDateTimeString());
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), 'proposal-8'));
    }

    public function test_numbers_that_could_not_be_read_are_read_in_the_next_run(): void
    {
        $this->sentProposal();
        $this->portal([$this->eventRow('event-1')], null);
        $this->assertThrows(fn () => app(PullEngagement::class)->handle(), PortalUnavailable::class);

        $this->portal([], $this->engagementAnswer());
        $this->assertSame(1, app(PullEngagement::class)->handle()->refreshedProposals);

        $this->portal([], null);
        $this->assertSame(0, app(PullEngagement::class)->handle()->refreshedProposals);
    }

    public function test_one_proposal_with_a_broken_answer_does_not_stop_the_others(): void
    {
        $this->sentProposal(7);
        $this->sentProposal(8);
        Http::fake([
            self::API.'events*' => Http::response($this->page([$this->eventRow('event-1'), $this->eventRow('event-2', ['external_id' => 'proposal-8'])], '2-0')),
            self::API.'proposals/proposal-7' => Http::response($this->engagementAnswer(['intent_level' => 'VERY HOT', 'visits' => -1])),
            self::API.'proposals/proposal-8' => Http::response($this->engagementAnswer(['external_id' => 'proposal-8'])),
        ]);

        $this->assertSame(1, app(PullEngagement::class)->handle()->refreshedProposals);
        $this->assertSame([0, 3], SentProposal::orderBy('proposal_id')->pluck('visits')->all());
    }

    public function test_a_proposal_the_portal_lost_is_not_asked_for_again(): void
    {
        $this->sentProposal();
        Http::fake([
            self::API.'events*' => Http::response($this->page([$this->eventRow('event-1')], '1-0')),
            self::API.'proposals/*' => Http::response('', 404),
        ]);

        app(PullEngagement::class)->handle();
        app(PullEngagement::class)->handle();

        Http::assertSentCount(3);
    }

    public function test_a_meeting_and_high_interest_are_told_once(): void
    {
        Event::fake([MeetingBooked::class, HighInterestReached::class]);
        $this->sentProposal();
        $this->portal([$this->bookingRow()], $this->engagementAnswer(['intent_level' => 'HIGH INTENT', 'intent_score' => 60]));

        app(PullEngagement::class)->handle();
        $this->portal([$this->bookingRow(), $this->eventRow('event-1')], $this->engagementAnswer(['intent_level' => 'HIGH INTENT']), '1-1');
        app(PullEngagement::class)->handle();

        $meeting = EngagementEvent::firstWhere('type', 'meeting_booked');
        $this->assertSame(['Asha', '+919876543210', '2026-12-24 05:30:00'], [$meeting->booking_name, $meeting->booking_whatsapp, $meeting->booking_starts_at->toDateTimeString()]);
        Event::assertDispatchedTimes(MeetingBooked::class, 1);
        Event::assertDispatched(MeetingBooked::class, fn (MeetingBooked $event): bool => $event->proposalId === 7 && $event->engagementEventId === $meeting->id);
        Event::assertDispatchedTimes(HighInterestReached::class, 1);
    }

    public function test_a_lower_level_is_not_told(): void
    {
        Event::fake([HighInterestReached::class]);
        $this->sentProposal();
        $this->portal([$this->eventRow('event-1')], $this->engagementAnswer());

        app(PullEngagement::class)->handle();

        Event::assertNotDispatched(HighInterestReached::class);
    }

    public function test_a_listener_that_fails_gets_the_meeting_again_and_stops_nothing(): void
    {
        $told = [];
        $fails = true;
        Event::listen(function (MeetingBooked $event) use (&$told, &$fails): void {
            throw_if($fails, new RuntimeException('Listener is broken'));
            $told[] = $event->proposalId;
        });
        $this->sentProposal();
        $this->portal([$this->bookingRow()], $this->engagementAnswer());

        app(PullEngagement::class)->handle();
        $this->assertSame([], $told);

        $fails = false;
        $this->portal([], $this->engagementAnswer(), '0-1');
        app(PullEngagement::class)->handle();
        app(PullEngagement::class)->handle();
        $this->assertSame([7], $told);
    }

    public function test_the_command_reports_problems_without_the_token(): void
    {
        Http::fake([self::API.'*' => Http::response('', 401)]);

        $this->artisan('intentscore:pull')
            ->expectsOutputToContain('INTENTSCORE_TOKEN')
            ->doesntExpectOutputToContain(self::TOKEN)
            ->assertFailed();
    }

    public function test_the_schedule_has_no_overlap_and_is_off_without_settings(): void
    {
        $task = collect(app(Schedule::class)->events())->sole(fn ($event): bool => str_contains($event->command, 'intentscore:pull'));

        $this->assertSame('*/5 * * * *', $task->expression);
        $this->assertTrue($task->withoutOverlapping);
        $this->assertTrue($task->filtersPass($this->app));

        config(['intentscore.token' => '']);
        $this->assertTrue($task->filtersPass($this->app));

        config(['intentscore.url' => null]);
        $this->assertFalse($task->filtersPass($this->app));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>|null  $engagement  Null means the portal is broken
     */
    private function portal(array $rows, ?array $engagement, string $next = '1-0'): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            self::API.'events*' => Http::response($this->page($rows, $next)),
            self::API.'proposals/*' => $engagement === null ? Http::response('', 500) : Http::response($engagement),
        ]);
    }
}
