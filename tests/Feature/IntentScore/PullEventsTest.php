<?php

namespace Tests\Feature\IntentScore;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\IntentScore\Actions\PullEngagement;
use Modules\IntentScore\Exceptions\PortalInvalidAnswer;
use Modules\IntentScore\Exceptions\PortalUnavailable;
use Modules\IntentScore\Models\EngagementEvent;
use Modules\IntentScore\Models\EventFeed;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class PullEventsTest extends IntentScoreTestCase
{
    public function test_it_reads_all_pages_and_saves_utc_times_and_the_cursor(): void
    {
        $this->sentProposal();
        $this->fakePages([
            '' => $this->page([$this->eventRow('event-1')], '1-0', true),
            '1-0' => $this->page([$this->eventRow('event-2', ['type' => 'time_spent', 'section' => 'pricing', 'duration_ms' => 16000])], '2-0'),
        ]);

        $result = app(PullEngagement::class)->handle();

        $this->assertSame([2, 1], [$result->newEvents, $result->refreshedProposals]);
        $this->assertSame('2-0', EventFeed::sole()->cursor);
        $this->assertSame('2026-12-23 03:31:00', EngagementEvent::firstWhere('portal_event_id', 'event-1')->occurred_at->toDateTimeString());
        $this->assertDatabaseHas('intentscore_events', ['portal_event_id' => 'event-2', 'section' => 'pricing', 'duration_ms' => 16000]);
    }

    public function test_the_next_run_goes_on_from_the_saved_cursor(): void
    {
        $this->sentProposal();
        $this->fakePages(['' => $this->page([$this->eventRow('event-9')], '9-0'), '9-0' => $this->page([], '9-0')]);

        app(PullEngagement::class)->handle();
        $second = app(PullEngagement::class)->handle();

        $this->assertSame(0, $second->newEvents);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'events?after=9-0'));
    }

    public function test_a_crash_between_pages_loses_nothing_and_saves_nothing_twice(): void
    {
        $this->sentProposal();
        $pages = ['' => $this->page([$this->eventRow('event-1')], '1-0', true)];
        $this->fakePages($pages, failing: true);

        $this->assertThrows(fn () => app(PullEngagement::class)->handle(), PortalUnavailable::class);
        $this->assertSame('1-0', EventFeed::sole()->cursor);

        // The portal repeats event-1 on the next page: it is known already.
        $this->refakePages($pages + ['1-0' => $this->page([$this->eventRow('event-1'), $this->eventRow('event-2')], '2-0')]);
        $this->assertSame(1, app(PullEngagement::class)->handle()->newEvents);
        $this->assertSame(['event-1', 'event-2'], EngagementEvent::orderBy('id')->pluck('portal_event_id')->all());
    }

    public function test_a_crash_while_saving_a_page_keeps_neither_the_events_nor_the_cursor(): void
    {
        $this->sentProposal();
        $this->fakePages(['' => $this->page([$this->eventRow('event-1')], '1-0')]);
        $crash = true;
        EventFeed::updating(function () use (&$crash): void {
            throw_if($crash, new RuntimeException('Power cut'));
        });

        $this->assertThrows(fn () => app(PullEngagement::class)->handle(), RuntimeException::class);
        $this->assertSame([0, null], [EngagementEvent::count(), EventFeed::sole()->cursor]);

        $crash = false;
        $this->assertSame(1, app(PullEngagement::class)->handle()->newEvents);
    }

    public function test_two_runs_at_once_save_each_event_once(): void
    {
        $this->sentProposal();
        $isFirst = true;
        Http::fake(function (Request $request) use (&$isFirst) {
            if ($isFirst) {
                $isFirst = false;
                app(PullEngagement::class)->handle();
            }

            return Http::response(str_contains($request->url(), 'events')
                ? $this->page([$this->eventRow('event-1')], '1-0')
                : $this->engagementAnswer());
        });

        $this->assertSame(0, app(PullEngagement::class)->handle()->newEvents);
        $this->assertSame(1, EngagementEvent::count());
    }

    public function test_the_second_run_waits_for_the_row_of_the_first(): void
    {
        $statements = [];
        DB::listen(function ($query) use (&$statements): void {
            $statements[] = $query->sql;
        });
        $this->fakePages(['' => $this->page([], '0-0')]);

        app(PullEngagement::class)->handle();

        $this->assertNotEmpty(preg_grep('/"intentscore_feeds".*for update/', $statements));
    }

    public function test_a_run_stops_at_its_page_limit(): void
    {
        config(['intentscore.pages_per_run' => 2]);
        $this->fakePages([
            '' => $this->page([], '1-0', true),
            '1-0' => $this->page([], '2-0', true),
            '2-0' => $this->page([], '3-0', true),
        ]);

        app(PullEngagement::class)->handle();

        $this->assertSame('2-0', EventFeed::sole()->cursor);
    }

    public function test_unknown_proposals_are_left_out_logged_and_do_not_stop_the_run(): void
    {
        $this->sentProposal();
        Log::spy();
        $this->fakePages(['' => $this->page([
            ['external_id' => 'lead-123'] + $this->bookingRow(),
            $this->eventRow('event-1'),
        ], '1-1')]);

        $this->assertSame(1, app(PullEngagement::class)->handle()->newEvents);
        $this->assertSame('1-1', EventFeed::sole()->cursor);
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context['external_ids'] === ['lead-123']
            && ! str_contains(json_encode($context), 'Asha'));
    }

    #[DataProvider('brokenPages')]
    public function test_a_broken_page_is_refused_and_the_cursor_stays(mixed $body): void
    {
        $this->sentProposal();
        EventFeed::create(['name' => 'events', 'cursor' => '5-0']);
        Http::fake([self::API.'events*' => Http::response($body)]);

        $this->assertThrows(fn () => app(PullEngagement::class)->handle(), PortalInvalidAnswer::class);
        $this->assertSame([0, '5-0'], [EngagementEvent::count(), EventFeed::sole()->cursor]);
    }

    public static function brokenPages(): array
    {
        return [
            'web page' => ['<html></html>'],
            'no list' => [['data' => null, 'next_after' => '6-0', 'has_more' => false]],
            'wrong cursor' => [['data' => [], 'next_after' => 6, 'has_more' => false]],
            'cursor with extras' => [['data' => [], 'next_after' => "6-0\n", 'has_more' => false]],
            'no has_more' => [['data' => [], 'next_after' => '6-0']],
            'same page for ever' => [['data' => [], 'next_after' => '5-0', 'has_more' => true]],
        ];
    }

    public function test_one_wrong_event_does_not_stop_the_others(): void
    {
        $this->sentProposal();
        $this->fakePages(['' => $this->page([
            'text',
            ['type' => '<script>'] + $this->eventRow('event-1'),
            ['occurred_at' => 'tomorrow'] + $this->eventRow('event-2'),
            ['id' => "event-3' or 1=1"] + $this->eventRow('event-3'),
            $this->eventRow('event-4'),
        ], '4-0')]);

        app(PullEngagement::class)->handle();

        $this->assertSame(['event-4'], EngagementEvent::pluck('portal_event_id')->all());
    }

    public function test_texts_of_visitors_are_cleaned_and_cut(): void
    {
        $this->sentProposal();
        $booking = $this->bookingRow();
        $booking['booking'] = ['name' => "A\u{0000}\u{202E}sha\n".str_repeat('x', 500), 'whatsapp' => 'call 98765<b>43210</b>'.str_repeat('1', 50), 'starts_at' => ['x']];
        $this->fakePages(['' => $this->page([
            $this->eventRow('event-1', ['label' => str_repeat('अ', 900), 'section' => ['pricing'], 'duration_ms' => -5, 'booking' => ['name' => 'Not a meeting']]),
            $booking,
        ], '1-1')]);

        app(PullEngagement::class)->handle();

        $event = EngagementEvent::firstWhere('portal_event_id', 'event-1');
        $this->assertSame([200, null, null, null], [mb_strlen($event->label), $event->section, $event->duration_ms, $event->booking_name]);
        $meeting = EngagementEvent::firstWhere('portal_event_id', 'booking-1');
        $this->assertStringStartsWith('A sha xxx', $meeting->booking_name);
        $this->assertSame([120, 20, null], [mb_strlen($meeting->booking_name), strlen($meeting->booking_whatsapp), $meeting->booking_starts_at]);
    }

    public function test_each_event_belongs_to_the_version_the_client_saw(): void
    {
        $this->sentProposal(versions: [1 => '2026-12-20 00:00:00', 2 => '2026-12-23 03:31:00', 4 => '2026-12-25 00:00:00']);
        $times = ['event-1' => '2026-12-19T00:00:00+05:30', 'event-2' => '2026-12-23T09:00:59+05:30', 'event-3' => '2026-12-23T09:01:00+05:30', 'event-4' => '2026-12-26T00:00:00+05:30'];
        $rows = array_map(fn (string $id): array => $this->eventRow($id, ['occurred_at' => $times[$id]]), array_keys($times));
        $this->fakePages(['' => $this->page($rows, '4-0')]);

        app(PullEngagement::class)->handle();

        $this->assertSame([1, 1, 2, 4], EngagementEvent::orderBy('id')->pluck('version')->all());
    }

    /** @param  array<string, array<string, mixed>>  $pages  By cursor */
    private function fakePages(array $pages, bool $failing = false): void
    {
        Http::fake(function (Request $request) use ($pages, $failing) {
            if (! str_contains($request->url(), '/events')) {
                return Http::response($this->engagementAnswer());
            }

            $page = $pages[$request->data()['after'] ?? ''] ?? null;

            return $page === null && $failing ? Http::response('', 500) : Http::response($page ?? $this->fail('Unexpected cursor.'));
        });
    }

    /** @param  array<string, array<string, mixed>>  $pages */
    private function refakePages(array $pages): void
    {
        Http::swap(new Factory);
        $this->fakePages($pages);
    }
}
