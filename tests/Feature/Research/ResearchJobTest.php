<?php

namespace Tests\Feature\Research;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use LogicException;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Leads\Events\BusinessAdded;
use Modules\Research\Actions\RunResearch;
use Modules\Research\Actions\StartResearch;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Events\OpportunityQualified;
use Modules\Research\Jobs\ResearchBusiness;
use Modules\Research\Models\OpportunityScore;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\ResearchDossier;
use PHPUnit\Framework\Attributes\DataProvider;

class ResearchJobTest extends ResearchTestCase
{
    public function test_the_same_event_twice_gives_one_job_and_one_dossier(): void
    {
        Queue::fake();
        $business = $this->business();

        event(new BusinessAdded($business->id));
        event(new BusinessAdded($business->id));

        Queue::assertPushedTimes(ResearchBusiness::class, 1);
        $this->assertSame(DossierStatus::Running, $this->dossier()->status);
    }

    public function test_a_business_that_is_gone_starts_nothing(): void
    {
        Queue::fake();

        event(new BusinessAdded(999));

        Queue::assertNothingPushed();
    }

    /** @param  list<string>  $askedAgain */
    #[DataProvider('steps')]
    public function test_it_goes_on_at_the_step_that_failed_and_pays_nothing_twice(string $failing, array $askedAgain): void
    {
        $answers = [
            'extract' => ['facts' => [$this->fact('products_services', 'It supplies milk.', 'We supply milk to 1,200 homes')]],
            'research' => ['conclusions' => [], 'opportunities' => [$this->opportunity(['U'])], 'conflicts' => []],
            'score' => $this->parts(90, ['U']),
        ];

        foreach ($answers as $task => $answer) {
            if ($task === $failing) {
                $this->ai->willAnswer($task, new AiUnavailable('Busy.'));
            }

            $this->ai->willAnswer($task, $answer);
        }

        $dossierId = $this->queuedDossier();
        $this->assertThrows(fn () => $this->app->make(RunResearch::class)->handle($dossierId), AiUnavailable::class);
        $claims = ResearchClaim::count();
        $asked = count($this->ai->requests);

        $this->app->make(RunResearch::class)->handle($dossierId);

        $this->assertSame($askedAgain, array_column(array_slice($this->ai->requests, $asked), 'task'));
        $this->assertSame(DossierStatus::Completed, $this->dossier()->status);
        $this->assertSame([1, 1], [$this->dossier()->sources()->count(), $this->dossier()->opportunities()->count()]);
        $this->assertSame($failing === 'extract' ? $claims + 1 : $claims, ResearchClaim::count());
        $this->assertCount(2, $this->openedAddresses());
    }

    /** @return array<string, array{string, list<string>}> */
    public static function steps(): array
    {
        return [
            'facts' => ['extract', ['extract', 'research', 'score']],
            'analysis' => ['research', ['research', 'score']],
            'score' => ['score', ['score']],
        ];
    }

    public function test_a_finished_dossier_is_not_paid_for_again_and_announced_once(): void
    {
        $this->answerEverything();
        $dossierId = $this->queuedDossier();

        $this->app->make(RunResearch::class)->handle($dossierId);
        $this->app->make(RunResearch::class)->handle($dossierId);

        $this->assertCount(3, $this->ai->requests);
        Event::assertDispatchedTimes(OpportunityQualified::class, 1);
    }

    public function test_a_crash_before_the_announcement_is_made_good(): void
    {
        $this->answerEverything();
        $dossierId = $this->queuedDossier();
        $this->app->make(RunResearch::class)->handle($dossierId);
        OpportunityScore::sole()->update(['announced_at' => null]);

        $this->app->make(RunResearch::class)->handle($dossierId);

        $this->assertCount(3, $this->ai->requests);
        Event::assertDispatchedTimes(OpportunityQualified::class, 2);
    }

    public function test_a_reached_limit_stops_with_the_reason_and_can_go_on_later(): void
    {
        $this->ai->willAnswer('extract', new AiLimitReached('The AI limit for 2026-12 is reached.'));
        $business = $this->business();

        event(new BusinessAdded($business->id));

        $this->assertSame([DossierStatus::Failed, 'The AI limit for 2026-12 is reached.'], [$this->dossier()->status, $this->dossier()->failure_reason]);

        $this->answerEverything();
        $this->app->make(StartResearch::class)->handle($business->id);

        $this->assertSame([DossierStatus::Completed, null, 1], [$this->dossier()->status, $this->dossier()->failure_reason, $this->dossier()->version]);
    }

    public function test_a_technical_error_does_not_show_its_details(): void
    {
        config(['research.score.qualify' => 0]);

        $this->assertThrows(fn () => event(new BusinessAdded($this->business()->id)), LogicException::class);

        $this->assertSame(DossierStatus::Failed, $this->dossier()->status);
        $this->assertStringNotContainsString('RESEARCH_QUALIFY_SCORE', $this->dossier()->failure_reason);
        $this->assertSame([], $this->openedAddresses());
    }

    public function test_a_real_worker_tries_a_busy_ai_again_later_and_then_gives_up(): void
    {
        config(['queue.default' => 'database']);
        $this->ai->willAnswer('extract', new AiUnavailable('Busy.'));
        event(new BusinessAdded($this->business()->id));

        $this->work();

        $this->assertSame([1, DossierStatus::Running], [DB::table('jobs')->count(), $this->dossier()->status]);
        $this->assertEqualsWithDelta(now()->addMinute()->getTimestamp(), DB::table('jobs')->value('available_at'), 5);

        foreach ([61, 301, 901] as $seconds) {
            $this->ai->willAnswer('extract', new AiUnavailable('Still busy.'));
            $this->travel($seconds)->seconds();
            $this->work();
        }

        $this->assertSame([0, 4], [DB::table('jobs')->count(), count($this->ai->requests)]);
        $this->assertSame([DossierStatus::Failed, 'Still busy.'], [$this->dossier()->status, $this->dossier()->failure_reason]);
    }

    public function test_a_job_waits_while_another_worker_has_the_same_dossier(): void
    {
        config(['queue.default' => 'database']);
        event(new BusinessAdded($this->business()->id));
        $job = new ResearchBusiness($this->dossier()->id);
        $lock = Cache::lock($job->middleware()[0]->getLockKey($job), 60);
        $this->assertTrue($lock->get());

        $this->work();

        $this->assertSame([1, 0], [DB::table('jobs')->count(), count($this->ai->requests)]);
        $this->assertSame([], $this->openedAddresses());
    }

    public function test_researching_again_keeps_the_old_version(): void
    {
        $this->answerEverything();
        $business = $this->business();
        event(new BusinessAdded($business->id));

        event(new BusinessAdded($business->id));
        $this->assertSame(1, ResearchDossier::count());

        $this->answerEverything();
        $this->app->make(StartResearch::class)->handle($business->id, newVersion: true);

        $this->assertSame([1, 2], ResearchDossier::orderBy('version')->pluck('version')->all());
        $this->assertSame(2, OpportunityScore::count());
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0]);
    }

    private function queuedDossier(): int
    {
        Queue::fake();

        return $this->app->make(StartResearch::class)->handle($this->business()->id)->id;
    }
}
