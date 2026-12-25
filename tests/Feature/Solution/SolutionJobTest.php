<?php

namespace Tests\Feature\Solution;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Modules\Ai\Exceptions\AiInvalidAnswer;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Leads\Actions\DeleteBusiness;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Exceptions\BusinessInUse;
use Modules\Research\Events\OpportunityQualified;
use Modules\Solution\Actions\RunSolution;
use Modules\Solution\Actions\StartSolution;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Events\SolutionReady;
use Modules\Solution\Jobs\BuildSolution;
use Modules\Solution\Models\PriceCalculation;
use Modules\Solution\Models\PricingSetting;
use Modules\Solution\Models\Solution;
use Modules\Solution\Models\SolutionModule;
use RuntimeException;

class SolutionJobTest extends SolutionTestCase
{
    public function test_a_qualified_business_gets_a_priced_solution_and_the_demo_is_told(): void
    {
        $this->minimumPrice();

        $solution = $this->solve();

        $this->assertSame([SolutionStatus::Ready, 1, $this->dossier->id], [$solution->status, $solution->version, $solution->dossier_id]);
        $this->assertNotNull($solution->announced_at);
        $this->assertSame(BusinessStatus::SolutionReady, $this->business->refresh()->status);
        Event::assertDispatched(SolutionReady::class, fn (SolutionReady $event): bool => $event->solutionId === $solution->id);
    }

    public function test_the_same_event_twice_gives_one_job(): void
    {
        Queue::fake();

        $this->qualify();
        $this->qualify();

        Queue::assertPushedTimes(BuildSolution::class, 1);
        $this->assertSame(1, Solution::count());
    }

    public function test_a_repeat_after_the_end_changes_and_pays_nothing(): void
    {
        $this->minimumPrice();
        $this->solve();

        $this->qualify();
        $this->app->make(RunSolution::class)->handle($this->solution()->id);

        $this->assertCount(1, $this->ai->requests);
        $this->assertSame([1, 1, 1], [Solution::count(), SolutionModule::count(), PriceCalculation::count()]);
        Event::assertDispatchedTimes(SolutionReady::class, 1);
    }

    public function test_a_new_research_version_gives_a_new_solution_version(): void
    {
        $this->minimumPrice();
        $first = $this->solve();
        $this->dossier = $this->newDossier(version: 2);

        $second = $this->solve();

        $this->assertSame([1, 2], [$first->version, $second->version]);
        $this->assertSame(SolutionStatus::Ready, $first->refresh()->status);
        $this->assertCount(2, $this->ai->requests);
    }

    public function test_only_the_newest_finished_research_counts_and_it_must_qualify(): void
    {
        Queue::fake();
        $this->newDossier(version: 2, isQualified: false);

        $this->qualify();
        event(new OpportunityQualified(999));

        Queue::assertNothingPushed();
        $this->assertSame(0, Solution::count());
    }

    public function test_a_crash_after_the_answer_does_not_pay_again(): void
    {
        $this->minimumPrice();
        $this->ai->willAnswer('solution', $this->answer());
        $isBroken = true;
        PriceCalculation::creating(function () use (&$isBroken): void {
            throw_if($isBroken, RuntimeException::class, 'Database gone.');
        });

        $this->assertThrows(fn () => $this->qualify(), RuntimeException::class);
        $this->assertSame([SolutionStatus::Failed, 0], [$this->solution()->status, PriceCalculation::count()]);
        $this->assertStringNotContainsString('Database', $this->solution()->status_reason);

        $isBroken = false;
        $this->app->make(StartSolution::class)->handle($this->business->id, retryFailed: true);

        $this->assertSame([SolutionStatus::Ready, null], [$this->solution()->status, $this->solution()->status_reason]);
        $this->assertCount(1, $this->ai->requests);
        $this->assertSame(1, SolutionModule::count());
    }

    public function test_a_crash_before_the_announcement_is_made_good(): void
    {
        $this->minimumPrice();
        $this->solve()->update(['announced_at' => null]);

        $this->qualify();

        $this->assertCount(1, $this->ai->requests);
        Event::assertDispatchedTimes(SolutionReady::class, 2);
    }

    public function test_a_repeated_event_does_not_pay_again_for_a_failed_answer_but_a_person_can(): void
    {
        $this->minimumPrice();
        $this->ai->willAnswer('solution', new AiInvalidAnswer('Claude gave no usable answer.'));
        $this->qualify();
        $this->assertSame([SolutionStatus::Failed, 'Claude gave no usable answer.'], [$this->solution()->status, $this->solution()->status_reason]);

        $this->qualify();
        $this->assertCount(1, $this->ai->requests);

        $this->ai->willAnswer('solution', $this->answer());
        $this->app->make(StartSolution::class)->handle($this->business->id, retryFailed: true);
        $this->assertSame([SolutionStatus::Ready, 1], [$this->solution()->status, Solution::count()]);
    }

    public function test_a_reached_limit_is_shown_as_the_reason(): void
    {
        $this->ai->willAnswer('solution', new AiLimitReached('The AI limit for 2026-12 is reached.'));

        $this->qualify();

        $this->assertSame('The AI limit for 2026-12 is reached.', $this->solution()->status_reason);
        Event::assertNotDispatched(SolutionReady::class);
    }

    public function test_wrong_cost_settings_stop_before_the_ai_is_paid(): void
    {
        PricingSetting::create(['key' => 'margin', 'value' => 100]);

        $this->qualify();

        $this->assertSame([], $this->ai->requests);
        $this->assertSame(SolutionStatus::Failed, $this->solution()->status);
        $this->assertStringContainsString('Gross margin in the price', $this->solution()->status_reason);
    }

    public function test_a_real_worker_tries_a_busy_ai_again_later(): void
    {
        config(['queue.default' => 'database']);
        $this->minimumPrice();
        $this->ai->willAnswer('solution', new AiUnavailable('Busy.'))->willAnswer('solution', $this->answer());
        $this->qualify();

        $this->work();
        $this->assertSame([1, SolutionStatus::Designing], [DB::table('jobs')->count(), $this->solution()->status]);

        $this->travel(61)->seconds();
        $this->work();
        $this->assertSame([0, SolutionStatus::Ready], [DB::table('jobs')->count(), $this->solution()->status]);
    }

    public function test_a_job_waits_while_another_worker_has_the_same_solution(): void
    {
        config(['queue.default' => 'database']);
        $this->qualify();
        $job = new BuildSolution($this->solution()->id);
        $this->assertTrue(Cache::lock($job->middleware()[0]->getLockKey($job), 60)->get());

        $this->work();

        $this->assertSame([1, 0], [DB::table('jobs')->count(), count($this->ai->requests)]);
    }

    public function test_the_ai_is_not_asked_inside_a_transaction(): void
    {
        $this->minimumPrice();
        $level = DB::transactionLevel();
        $seen = null;
        $this->ai->willAnswer('solution', $this->answer());
        DB::listen(function () use (&$seen): void {
            if (count($this->ai->requests) === 0) {
                $seen = DB::transactionLevel();
            }
        });

        Queue::fake();
        $this->qualify();
        $this->app->make(RunSolution::class)->handle($this->solution()->id);

        $this->assertSame($level, $seen);
    }

    public function test_a_business_with_a_solution_cannot_be_deleted(): void
    {
        $this->minimumPrice();
        $this->solve();
        $this->dossier = $this->newDossier(version: 2);
        $this->solve();

        try {
            $this->app->make(DeleteBusiness::class)->handle($this->business);
            $this->fail('The business was deleted.');
        } catch (BusinessInUse $exception) {
            $this->assertStringContainsString('2 solutions', $exception->getMessage());
        }
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0]);
    }
}
