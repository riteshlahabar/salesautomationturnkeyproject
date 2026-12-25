<?php

namespace Tests\Feature\Dashboard;

use Modules\Ai\Models\AiMonthlySpend;
use Modules\Dashboard\Data\AiMonth;
use Modules\Dashboard\Data\NextAction;
use Modules\Dashboard\Services\AiSpending;
use Modules\Dashboard\Services\NextActions;
use Modules\Demo\Enums\DemoStatus;
use Modules\IntentScore\Enums\IntentLevel;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;
use Modules\Research\Enums\DossierStatus;
use Modules\Solution\Enums\SolutionStatus;

class BriefingTest extends DashboardTestCase
{
    public function test_actions_come_in_order_and_each_has_its_reason(): void
    {
        $this->signInAsSuperAdministrator();
        AiMonthlySpend::create(['month' => '2026-12', 'spent_nano_usd' => 9_000_000_000]);
        $this->research($this->business('Best Prospect'), score: 90);
        $this->research($this->business('Failed'), DossierStatus::Failed, null);
        $upload = LeadImportBatch::factory()->create();
        LeadImportRow::factory()->for($upload, 'batch')->create(['status' => ImportRowStatus::Review]);
        $this->demo($this->solution($this->research($this->business('Blocked Demo'))), DemoStatus::Blocked);
        $this->solution($this->research($this->business('Unclear')), SolutionStatus::NeedsPerson, ['status_reason' => 'Choose a minimum price.']);
        $this->sentProposal(1, [1 => '2026-12-20 05:00:00']);
        $this->sentProposal(2, [], ['failure_reason' => 'The portal is not reachable.']);
        $this->sentProposal(3, values: ['intent_level' => IntentLevel::High, 'intent_score' => 88, 'visits' => 5, 'last_activity_at' => '2026-12-24 05:00:00']);
        $this->meeting($this->sentProposal(4), '2026-12-25 09:00:00');

        $actions = $this->actions();

        $this->assertSame([
            'Prepare the meeting about TK-4' => 'It starts on 25/12/2026 02:30 PM.',
            'Call the client of TK-3' => 'High interest and no meeting yet: score 88, 5 visits, last seen on 24/12/2026 10:30 AM.',
            'Check the monthly AI limit' => '$9.00 of $10.00 is used. At the limit all AI work stops.',
            'Send proposal 2 again' => 'It was not sent: The portal is not reachable.',
            'Decide about the solution for Unclear' => 'Choose a minimum price.',
            'Check the demo for Blocked Demo' => 'Its test still finds serious faults after the last repair, so it cannot be sent.',
            'Ask the client of TK-1 if the link arrived' => 'Sent on 20/12/2026 10:30 AM and not opened yet.',
            'Review the uploaded rows that could be duplicates' => 'These businesses are not added until you decide. This opens the oldest upload.',
            'Continue the research that failed' => 'Research stopped for 1 business, so no solution can be made.',
            'Read the research of Best Prospect' => 'New and qualified, score 90 of 100. Orders are written in a book.',
        ], array_column($actions, 'reason', 'title'));
        $this->assertStringEndsWith('/admin/proposals/2', $actions[3]->url);
        $this->assertStringContainsString("/admin/uploads/{$upload->id}", $actions[7]->url);

        $this->get($actions[7]->url)->assertOk();
        $this->get($actions[8]->url)->assertOk();
        $this->get($actions[9]->url)->assertOk();
    }

    public function test_what_is_old_done_or_switched_off_asks_for_nothing(): void
    {
        $this->signInAsSuperAdministrator();
        $old = ['intent_level' => IntentLevel::High, 'last_activity_at' => '2026-12-10 05:00:00', 'visits' => 1];
        $this->sentProposal(1, values: $old);
        $this->sentProposal(2, values: [...$old, 'last_activity_at' => self::NOW, 'bookings' => 1]);
        $this->sentProposal(3, [1 => '2026-12-24 05:00:00']);
        $this->sentProposal(4, [1 => '2026-12-01 05:00:00']);
        $this->meeting($this->sentProposal(5), '2026-12-25 04:00:00');
        $this->meeting($this->sentProposal(6), '2026-12-27 05:00:00');
        $off = $this->business('Switched off', isActive: false);
        $this->solution($this->research($off, score: 90), SolutionStatus::NeedsPerson);
        $this->research($this->business('Old Prospect'), completedAt: '2026-12-20 05:00:00', score: 90);

        $this->assertSame([], $this->actions());
    }

    public function test_a_meeting_without_a_readable_time_is_not_forgotten(): void
    {
        $this->signInAsSuperAdministrator();
        $this->meeting($this->sentProposal(1), null);

        $this->assertSame(['Ask for the time of the meeting about TK-1'], array_column($this->actions(), 'title'));
        $this->get(self::PATH)->assertOk()->assertSee('Not known');
    }

    public function test_the_list_stays_short(): void
    {
        $this->signInAsSuperAdministrator();

        foreach (range(1, 9) as $number) {
            $this->sentProposal($number, [], ['failure_reason' => 'No connection.']);
        }

        $this->assertCount(3, $this->actions());
    }

    public function test_uploads_since_yesterday_are_added_up(): void
    {
        $this->signInAsSuperAdministrator();
        $counts = ['total_count' => 1200, 'added_count' => 1100, 'duplicate_count' => 77];
        LeadImportBatch::factory()->create()->forceFill([...$counts, 'created_at' => '2026-12-23 18:30:00'])->save();
        LeadImportBatch::factory()->create()->forceFill([...$counts, 'created_at' => '2026-12-23 18:29:59'])->save();

        $this->get(self::PATH)->assertOk()
            ->assertSee('24/12/2026 12:00 AM')
            ->assertSeeInOrder(['Rows uploaded', '1,200', 'New from uploads', '1,100', 'Duplicates', '77']);
    }

    public function test_ai_spending_is_of_this_month_in_india(): void
    {
        $this->signInAsSuperAdministrator();
        AiMonthlySpend::create(['month' => '2026-12', 'spent_nano_usd' => 2_509_999_999]);
        $this->get(self::PATH)->assertSee('$2.50')->assertSee('25% of the limit')->assertSee('$10.00');

        $this->travelTo('2026-12-31 18:30:00');
        $this->assertSame(0, app(AiSpending::class)->thisMonth()->spent);

        config(['ai.monthly_limit_usd_cents' => null]);
        $this->get(self::PATH)->assertOk()->assertSee('No monthly limit is set')->assertSee('Set the monthly AI limit');
        $this->assertSame('$1,234,567.05', AiMonth::dollars(1_234_567_050_000_000));
    }

    /** @return list<NextAction> */
    private function actions(): array
    {
        return app(NextActions::class)->list(app(AiSpending::class)->thisMonth());
    }
}
