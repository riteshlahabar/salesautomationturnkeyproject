<?php

namespace Tests\Feature\Dashboard;

use Modules\Dashboard\Support\Duration;
use Modules\IntentScore\Enums\IntentLevel;

class ProposalEngagementTest extends DashboardTestCase
{
    public function test_it_shows_visits_time_clicks_and_bookings(): void
    {
        $this->signInAsSuperAdministrator();
        $proposal = $this->sentProposal(7, [1 => '2026-12-20 05:00:00', 2 => '2026-12-21 05:00:00'], [
            'url' => 'https://portal.test/35/asha-dairy',
            'visits' => 12,
            'repeat_visits' => 4,
            'active_seconds' => 95,
            'section_seconds' => ['overview' => 15, 'pricing' => 80],
            'cta_clicks' => 3,
            'bookings' => 1,
            'intent_score' => 85,
            'intent_level' => IntentLevel::High,
            'last_activity_at' => self::NOW,
        ]);
        $this->event($proposal, 'page_opened', '2026-12-24 18:30:00', ['version' => 2]);
        $this->event($proposal, 'whatsapp_clicked', values: ['label' => 'Chat with us', 'section' => 'footer']);
        $this->event($proposal, 'time_spent', values: ['section' => 'Not a click', 'duration_ms' => 1000]);
        $this->meeting($proposal, '2026-12-26 05:30:00');
        $this->event($this->sentProposal(8), 'cta_clicked', values: ['label' => 'Click of another client']);

        $this->get('/admin/engagement/7')->assertOk()
            ->assertSee('Engagement of TK-7')
            ->assertSeeInOrder(['12', '1 min 35 s', '85'])
            ->assertSee('Version 2 sent on 21/12/2026 10:30 AM')
            ->assertSee('High intent')
            ->assertSeeInOrder(['pricing', '1 min 20 s', 'width: 100%', 'overview', '15 s', 'width: 18%'], false)
            ->assertSeeInOrder(['26/12/2026 11:00 AM', 'Asha Patil', '+919876543210'])
            ->assertSeeInOrder(['WhatsApp', 'Chat with us', 'footer'])
            ->assertSee('25/12/2026 12:00 AM')
            ->assertSee('href="https://portal.test/35/asha-dairy"', false)
            ->assertDontSee('Not a click')
            ->assertDontSee('Click of another client');
    }

    public function test_texts_of_visitors_are_escaped_on_both_pages(): void
    {
        $this->signInAsSuperAdministrator();
        $bad = '<script>alert(1)</script>';
        $proposal = $this->sentProposal(7, values: [
            'reference' => "TK{$bad}",
            'failure_reason' => "Reason{$bad}",
            'section_seconds' => ["Section{$bad}" => 5],
            'visits' => 1,
            'last_activity_at' => now(),
        ]);
        $this->event($proposal, 'cta_clicked', values: ['label' => "Label{$bad}", 'section' => "Part{$bad}"]);
        $this->meeting($proposal, '2026-12-25 09:00:00', ['booking_name' => "Name{$bad}", 'booking_whatsapp' => '<b>1</b>']);

        $this->get('/admin/engagement/7')->assertOk()
            ->assertDontSee($bad, false)
            ->assertDontSee('<b>1</b>', false)
            ->assertSee(["TK{$bad}", "Reason{$bad}", "Section{$bad}", "Label{$bad}", "Part{$bad}", "Name{$bad}"]);
        $this->get(self::PATH)->assertOk()
            ->assertDontSee($bad, false)
            ->assertDontSee('<b>1</b>', false)
            ->assertSee(["TK{$bad}", "Reason{$bad}", "Name{$bad}"]);
    }

    public function test_an_empty_proposal_opens_and_an_unknown_one_is_not_found(): void
    {
        $this->signInAsSuperAdministrator();
        $this->sentProposal(7, []);

        $this->get('/admin/engagement/7')->assertOk()->assertSee('Engagement of proposal 7')->assertSee('Not sent yet.');
        $this->get('/admin/engagement/999')->assertNotFound();
        $this->get('/admin/engagement/abc')->assertNotFound();
    }

    public function test_durations_are_easy_to_read(): void
    {
        $this->assertSame(['0 s', '59 s', '1 min 0 s', '1 h 2 min'], array_map(Duration::format(...), [0, 59, 60, 3725]));
    }
}
