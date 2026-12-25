<?php

namespace Tests\Feature\Demo;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Demo\Actions\RunDemo;
use Modules\Demo\Actions\StartDemo;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Jobs\BuildDemo;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoTest;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Services\PublishableDemos;
use Modules\Leads\Enums\BusinessStatus;
use RuntimeException;

class BuildDemoTest extends DemoTestCase
{
    public function test_a_ready_solution_gives_one_tested_demo(): void
    {
        $this->ai->willAnswer('demo', DemoContent::answer());

        $this->solutionIsReady();

        $version = $this->demo()->versions()->sole();
        $test = $version->tests()->sole();
        $this->assertSame([], $test->findings);
        $this->assertSame([DemoStatus::Ready, $this->business->id], [$this->demo()->status, $this->demo()->business_id]);
        $this->assertSame([1, 0, true], [$version->version, $version->repair_attempt, $version->is_publishable]);
        $this->assertSame([0, 0, true], [$test->critical_count, $test->warning_count, $test->is_publishable]);
        Storage::disk('local')->assertExists($version->file_path);
        $this->assertSame(BusinessStatus::DemoReady, $this->business->refresh()->status);
    }

    public function test_the_same_event_again_makes_and_pays_for_nothing(): void
    {
        $this->ai->willAnswer('demo', DemoContent::answer());

        $this->solutionIsReady();
        $this->solutionIsReady();
        $this->app->make(RunDemo::class)->handle(self::SOLUTION);

        $this->assertSame([1, 1, 1], [count($this->ai->requests), DemoVersion::count(), $this->specsRead]);
    }

    public function test_two_events_before_the_job_runs_give_one_job(): void
    {
        Queue::fake();

        $this->solutionIsReady();
        $this->solutionIsReady();

        Queue::assertPushedTimes(BuildDemo::class, 1);
    }

    public function test_the_ai_is_told_the_design_but_no_contact_details(): void
    {
        $this->business->update(['mobile' => '9812345678', 'email' => 'owner@asha.test', 'contact_person' => 'Secret Person']);
        $this->ai->willAnswer('demo', DemoContent::answer());

        $this->solutionIsReady();

        $request = $this->ai->requests[0];
        $this->assertStringContainsString('"S2":{"name":"Orders"', $request->input);
        $this->assertStringContainsString('"F1":"Payment by UPI"', $request->input);
        $this->assertStringContainsString('Never use these words: cost,', $request->system);
        $this->assertSame($this->business->id, $request->businessId);
        foreach (['9812345678', 'owner@asha.test', 'Secret Person'] as $private) {
            $this->assertStringNotContainsString($private, $request->input.$request->system);
        }
    }

    public function test_only_the_broken_part_is_repaired_and_the_history_stays(): void
    {
        $broken = DemoContent::answer();
        $broken['screens'][1]['intro'] = 'Lorem ipsum for only ₹500.';
        $repair = DemoContent::repair();
        $repair['screens'] = [
            [...DemoContent::answer()['screens'][1], 'intro' => 'Every order in one list.'],
            [...DemoContent::answer()['screens'][0], 'intro' => 'This part was not asked for.'],
        ];
        $this->ai->willAnswer('demo', $broken)->willAnswer('demo_repair', $repair);

        $this->solutionIsReady();

        $request = $this->ai->requestsFor('demo_repair')[0];
        $this->assertStringContainsString('"part":"S2","defect":"The text has money: \"₹\"."', $request->input);
        $this->assertStringNotContainsString('Today at a glance', $request->input);
        $versions = $this->demo()->versions()->orderBy('version')->get();
        $this->assertSame([[1, 0, false], [2, 1, true]], $versions->map(fn (DemoVersion $version): array => [$version->version, $version->repair_attempt, $version->is_publishable])->all());
        $this->assertSame([2, 0], DemoTest::orderBy('id')->pluck('critical_count')->all());
        $this->assertSame(DemoStatus::Ready, $this->demo()->status);
        $html = $this->app->make(PublishableDemos::class)->latestFor(self::SOLUTION)->html;
        $this->assertStringContainsString('Every order in one list.', $html);
        $this->assertStringNotContainsString('This part was not asked for.', $html);
    }

    public function test_a_missing_screen_workflow_and_label_are_added_by_a_repair(): void
    {
        $answer = DemoContent::answer();
        $broken = [...$answer, 'screens' => [$answer['screens'][0], $answer['screens'][2]], 'workflows' => [], 'simulated' => [$answer['simulated'][1]]];
        $repair = [...$answer, 'screens' => [$answer['screens'][1]], 'simulated' => [$answer['simulated'][0]]];
        $this->ai->willAnswer('demo', $broken)->willAnswer('demo_repair', $repair);

        $this->solutionIsReady();

        $this->assertSame(DemoStatus::Ready, $this->demo()->status);
        $this->assertSame(['S1', 'S2', 'S3'], array_keys(DemoVersion::orderByDesc('version')->first()->content['screens']));
    }

    public function test_repairs_stop_at_the_limit_and_nothing_is_published(): void
    {
        config(['demo.max_repairs' => 1]);
        $broken = DemoContent::answer();
        $broken['welcome'] = 'Our margin is small.';
        $this->ai->willAnswer('demo', $broken)->willAnswer('demo_repair', [...DemoContent::repair(), 'welcome' => 'The margin again.']);

        $this->solutionIsReady();
        $this->solutionIsReady();

        $this->assertSame([DemoStatus::Blocked, 2], [$this->demo()->status, count($this->ai->requests)]);
        $this->assertNull($this->app->make(PublishableDemos::class)->latestFor(self::SOLUTION));
    }

    public function test_a_person_can_ask_for_a_new_round(): void
    {
        config(['demo.max_repairs' => 0]);
        $this->ai->willAnswer('demo', [...DemoContent::answer(), 'welcome' => 'The price is good.'])->willAnswer('demo', DemoContent::answer());
        $this->solutionIsReady();
        $this->assertSame(DemoStatus::Blocked, $this->demo()->status);
        $this->assertSame(BusinessStatus::Added, $this->business->refresh()->status);

        $this->app->make(StartDemo::class)->handle(self::SOLUTION, newRound: true);

        $this->assertSame([DemoStatus::Ready, 2, 2], [$this->demo()->status, $this->demo()->round, $this->specsRead]);
        $this->assertSame([[1, 1], [2, 2]], DemoVersion::orderBy('id')->get()->map(fn (DemoVersion $version): array => [$version->version, $version->round])->all());
        $this->assertSame(2, $this->app->make(PublishableDemos::class)->latestFor(self::SOLUTION)->version);
    }

    public function test_a_try_after_a_crash_goes_on_with_the_paid_answer(): void
    {
        $this->ai->willAnswer('demo', DemoContent::answer());
        Queue::fake();
        Storage::shouldReceive('disk')->once()->andThrow(new RuntimeException('The disk is full.'));
        $this->assertThrows(fn () => $this->app->make(RunDemo::class)->handle(self::SOLUTION), RuntimeException::class);
        $this->assertSame([1, null], [DemoVersion::count(), DemoVersion::sole()->file_path]);
        Storage::clearResolvedInstances();
        $this->app->forgetInstance('filesystem');
        Storage::fake('local');

        $this->app->make(RunDemo::class)->handle(self::SOLUTION);

        $this->assertSame([DemoStatus::Ready, 1, 1], [$this->demo()->status, count($this->ai->requests), DemoVersion::count()]);
    }

    public function test_a_crash_after_the_test_does_not_test_into_the_history_twice(): void
    {
        $this->ai->willAnswer('demo', DemoContent::answer());
        $this->solutionIsReady();
        $this->demo()->update(['status' => DemoStatus::Running]);

        $this->app->make(RunDemo::class)->handle(self::SOLUTION);

        $this->assertSame([DemoStatus::Ready, 1, 1], [$this->demo()->status, DemoTest::count(), count($this->ai->requests)]);
    }

    public function test_a_reached_limit_stops_with_the_reason_and_goes_on_later(): void
    {
        $this->ai->willAnswer('demo', new AiLimitReached('The AI limit for 2026-12 is reached.'));
        $this->solutionIsReady();
        $this->assertSame([DemoStatus::Failed, 'The AI limit for 2026-12 is reached.'], [$this->demo()->status, $this->demo()->failure_reason]);

        $this->ai->willAnswer('demo', DemoContent::answer());
        $this->solutionIsReady();

        $this->assertSame([DemoStatus::Ready, null, 1], [$this->demo()->status, $this->demo()->failure_reason, Demo::count()]);
    }

    public function test_a_solution_without_screens_costs_nothing(): void
    {
        $this->spec = new DemoSpec(self::SOLUTION, $this->business->id, 'Empty', '', [], [], []);

        $this->solutionIsReady();

        $this->assertSame([0, 0], [count($this->ai->requests), Demo::count()]);
    }

    public function test_a_real_worker_tries_a_busy_ai_again_later(): void
    {
        config(['queue.default' => 'database']);
        $this->ai->willAnswer('demo', new AiUnavailable('Busy.'))->willAnswer('demo', DemoContent::answer());
        $this->solutionIsReady();

        $this->work();
        $this->assertSame([1, DemoStatus::Running], [DB::table('jobs')->count(), $this->demo()->status]);

        $this->travel(61)->seconds();
        $this->work();
        $this->assertSame([0, DemoStatus::Ready], [DB::table('jobs')->count(), $this->demo()->status]);
    }

    public function test_a_job_waits_while_another_worker_has_the_same_demo(): void
    {
        config(['queue.default' => 'database']);
        $this->solutionIsReady();
        $job = new BuildDemo(self::SOLUTION);
        $this->assertTrue(Cache::lock($job->middleware()[0]->getLockKey($job), 60)->get());

        $this->work();

        $this->assertSame([1, 0], [DB::table('jobs')->count(), count($this->ai->requests)]);
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0]);
    }
}
