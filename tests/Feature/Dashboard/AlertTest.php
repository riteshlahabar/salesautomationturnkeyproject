<?php

namespace Tests\Feature\Dashboard;

use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Access\Models\User;
use Modules\Dashboard\Enums\AlertKind;
use Modules\Dashboard\Filament\Pages\Dashboard;
use Modules\Dashboard\Models\Alert;
use Modules\Dashboard\Models\AlertRead;
use Modules\Dashboard\Repositories\AlertRepository;
use Modules\IntentScore\Actions\AnnounceEngagement;
use Modules\IntentScore\Enums\IntentLevel;
use Modules\IntentScore\Events\HighInterestReached;
use Modules\IntentScore\Events\MeetingBooked;

class AlertTest extends DashboardTestCase
{
    public function test_a_booked_meeting_and_high_interest_each_make_one_alert(): void
    {
        $proposal = $this->sentProposal(7, values: ['intent_level' => IntentLevel::High]);
        $meeting = $this->meeting($proposal, '2026-12-26 05:30:00');

        app(AnnounceEngagement::class)->handle();
        app(AnnounceEngagement::class)->handle();

        $this->assertSame(
            [[AlertKind::MeetingBooked, 7, $meeting->id], [AlertKind::HighInterest, 7, null]],
            Alert::query()->orderBy('id')->get()->map(fn (Alert $alert): array => [$alert->kind, $alert->proposal_id, $alert->engagement_event_id])->all(),
        );
        $this->assertNotNull($meeting->refresh()->announced_at);
    }

    public function test_repeated_events_in_one_transaction_change_nothing_and_do_not_break_it(): void
    {
        $proposal = $this->sentProposal(7);
        $first = $this->meeting($proposal, null);
        $second = $this->meeting($proposal, null);

        DB::transaction(function () use ($first, $second): void {
            foreach ([1, 2] as $time) {
                event(new MeetingBooked(7, $first->id));
                event(new MeetingBooked(7, $second->id));
                event(new HighInterestReached(7));
            }
        });

        $this->assertSame(3, Alert::query()->count());
    }

    public function test_an_alert_is_lost_together_with_the_transaction_that_told_it(): void
    {
        $this->sentProposal(7);

        rescue(fn () => DB::transaction(function (): void {
            event(new HighInterestReached(7));

            throw new \RuntimeException('Stopped.');
        }), report: false);

        $this->assertSame(0, Alert::query()->count());
    }

    public function test_each_user_reads_alerts_for_themselves(): void
    {
        $this->sentProposal(7);
        $this->sentProposal(8);
        event(new HighInterestReached(7));
        event(new HighInterestReached(8));
        $other = User::factory()->superAdministrator()->create();
        $this->signInAsSuperAdministrator();
        [$first, $second] = Alert::query()->orderBy('id')->pluck('id')->all();
        $this->assertSame('2', Dashboard::getNavigationBadge());

        $page = Livewire::test(Dashboard::class)
            ->assertSee('High interest, new')
            ->call('markAlertRead', $first)
            ->call('markAlertRead', $first);

        $this->assertSame('1', Dashboard::getNavigationBadge());
        $this->assertSame([$second, $first], $page->viewData('alerts')->modelKeys());

        $page->call('markAllAlertsRead', $second)->assertDontSee('High interest, new')->assertDontSee('Mark all as read');
        $this->assertNull(Dashboard::getNavigationBadge());
        $this->assertSame(2, app(AlertRepository::class)->countUnread($other->id));
    }

    public function test_an_alert_that_came_in_after_the_page_was_shown_stays_unread(): void
    {
        $this->sentProposal(7);
        $this->sentProposal(8);
        $this->signInAsSuperAdministrator();
        event(new HighInterestReached(7));
        $page = Livewire::test(Dashboard::class);
        $seen = $page->viewData('alerts')->max('id');
        event(new HighInterestReached(8));

        $page->call('markAllAlertsRead', $seen)->call('markAlertRead', 999999);

        $this->assertSame([$seen], AlertRead::query()->pluck('alert_id')->all());
    }
}
