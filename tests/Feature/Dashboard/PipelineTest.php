<?php

namespace Tests\Feature\Dashboard;

use Livewire\Livewire;
use Modules\Dashboard\Data\Count;
use Modules\Dashboard\Enums\DashboardPeriod;
use Modules\Dashboard\Filament\Pages\Dashboard;
use Modules\Dashboard\Services\CurrentWork;
use Modules\Dashboard\Services\Pipeline;
use Modules\Demo\Enums\DemoStatus;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;
use Modules\Research\Enums\DossierStatus;
use Modules\Solution\Enums\SolutionStatus;

class PipelineTest extends DashboardTestCase
{
    public function test_every_step_is_counted_and_repeats_count_once(): void
    {
        $this->signInAsSuperAdministrator();
        $asha = $this->business();
        $this->research($asha, score: 70);
        $solution = $this->solution($this->research($asha, version: 2, score: 80));
        $this->demo($solution);
        $this->research($this->business('Ravi Tools'), DossierStatus::Limited, score: 20);
        $this->business('Not researched');

        $proposal = $this->sentProposal(1, values: ['high_interest_announced_at' => now()]);
        $this->sentProposal(2);
        $this->sentProposal(3, []);
        $this->event($proposal, 'page_opened');
        $this->event($proposal, 'page_opened');
        $this->meeting($proposal, null);

        $this->assertSame([
            'Businesses added' => 3,
            'Researched' => 2,
            'Qualified' => 1,
            'Solution ready' => 1,
            'Demo ready' => 1,
            'Proposal made' => 0,
            'Proposal sent' => 2,
            'Proposal opened' => 1,
            'High interest' => 1,
            'Meeting booked' => 1,
        ], $this->numbers(DashboardPeriod::Today));
    }

    public function test_a_day_begins_at_midnight_in_india(): void
    {
        $this->signInAsSuperAdministrator();
        $this->business('Before midnight', '2026-12-24 18:29:59');
        $this->business('At midnight', '2026-12-24 18:30:00');
        $this->business('Seventh day', '2026-12-18 18:30:00');
        $this->business('Eighth day', '2026-12-18 18:29:59');
        $this->business('First of the month', '2026-11-30 18:30:00');
        $this->business('Thirtieth day', '2026-11-25 18:30:00');
        $this->business('Too old', '2026-11-25 18:29:59');

        $counts = array_map(fn (DashboardPeriod $period): int => $this->numbers($period)['Businesses added'], DashboardPeriod::cases());

        $this->assertSame([1, 3, 6, 5], $counts);
    }

    public function test_after_midnight_in_india_it_is_a_new_month_although_utc_is_behind(): void
    {
        $this->travelTo('2026-12-31 19:00:00');

        $this->assertSame('2026-12-31 18:30:00', DashboardPeriod::ThisMonth->start()->toDateTimeString());
        $this->assertSame('2026-12-31 18:30:00', DashboardPeriod::Today->start()->toDateTimeString());
    }

    public function test_a_new_version_is_not_a_new_proposal(): void
    {
        $this->signInAsSuperAdministrator();
        $this->sentProposal(1, [1 => '2026-12-20 05:00:00', 2 => self::NOW]);

        $this->assertSame(0, $this->numbers(DashboardPeriod::Today)['Proposal sent']);
        $this->assertSame(1, $this->numbers(DashboardPeriod::SevenDays)['Proposal sent']);
    }

    public function test_waiting_work_counts_only_the_newest_version(): void
    {
        $this->signInAsSuperAdministrator();
        $asha = $this->business();
        $old = $this->research($asha, DossierStatus::Failed, null);
        $oldSolution = $this->solution($old, SolutionStatus::Failed);
        $this->demo($oldSolution, DemoStatus::Blocked);
        $new = $this->solution($this->research($asha, version: 2), SolutionStatus::NeedsPerson);
        $this->demo($new, DemoStatus::Failed);
        $this->research($this->business('Ravi Tools'), DossierStatus::Failed, null);
        $this->research($this->business('Busy'), DossierStatus::Running, null);
        $this->sentProposal(1, [], ['failure_reason' => 'No connection.']);
        LeadImportRow::factory()->for(LeadImportBatch::factory(), 'batch')->create(['status' => ImportRowStatus::Review]);
        LeadImportRow::factory()->for(LeadImportBatch::factory(), 'batch')->create(['status' => ImportRowStatus::Duplicate]);

        $work = app(CurrentWork::class)->now();

        $this->assertSame([
            'Uploaded rows to review' => 1,
            'Research failed' => 1,
            'Solutions that need a decision' => 1,
            'Solutions failed' => 0,
            'Demos blocked by their test' => 0,
            'Demos failed' => 1,
            'Proposals waiting for approval' => 0,
            'Proposals not written because of a problem' => 0,
            'Proposals not sent because of a problem' => 1,
        ], $this->byLabel($work->waiting));
        $this->assertSame(['Research' => 1, 'Solutions' => 0, 'Demos' => 0], $this->byLabel($work->running));
    }

    public function test_the_date_range_can_be_changed_and_a_wrong_one_shows_today(): void
    {
        $this->signInAsSuperAdministrator();
        $this->business('Old', '2026-12-20 05:00:00');

        $page = Livewire::test(Dashboard::class)->assertViewHas('steps', fn (array $steps): bool => $steps[0]->number === 0);
        $page->set('period', '7-days')->assertViewHas('steps', fn (array $steps): bool => $steps[0]->number === 1);
        $page->set('period', 'for-ever')->assertOk()->assertViewHas('selected', DashboardPeriod::Today);

        $this->get(self::PATH.'?period=30-days')->assertOk();
        $this->get(self::PATH.'?period[]=today')->assertOk();
    }

    public function test_numbers_link_to_their_lists(): void
    {
        $this->signInAsSuperAdministrator();

        $this->get(self::PATH)->assertOk()
            ->assertSee(route('filament.admin.resources.businesses.index'))
            ->assertSee(route('filament.admin.resources.uploads.index'))
            ->assertSee(route('filament.admin.resources.research.index', ['filters' => ['status' => ['value' => 'failed']]]));
    }

    /** @return array<string, int> */
    private function numbers(DashboardPeriod $period): array
    {
        return $this->byLabel(app(Pipeline::class)->since($period->start()));
    }

    /**
     * @param  list<Count>  $counts
     * @return array<string, int>
     */
    private function byLabel(array $counts): array
    {
        return array_column($counts, 'number', 'label');
    }
}
