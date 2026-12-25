<?php

namespace Tests\Feature\Demo;

use Illuminate\Support\Facades\Event;
use Modules\Demo\Actions\RunDemo;
use Modules\Demo\Events\DemoReady;

class DemoReadyTest extends DemoTestCase
{
    public function test_it_is_told_when_a_demo_may_be_sent_and_again_when_a_job_runs_again(): void
    {
        Event::fake([DemoReady::class]);
        $this->ai->willAnswer('demo', DemoContent::answer());

        $this->solutionIsReady();
        Event::assertDispatched(fn (DemoReady $event): bool => $event->solutionId === self::SOLUTION);

        // As after a crash between saving the demo and telling it.
        app(RunDemo::class)->handle(self::SOLUTION);
        Event::assertDispatchedTimes(DemoReady::class, 2);
        $this->assertCount(1, $this->ai->requests);
    }

    public function test_a_blocked_demo_is_not_told(): void
    {
        config(['demo.max_repairs' => 0]);
        Event::fake([DemoReady::class]);
        $this->ai->willAnswer('demo', [...DemoContent::answer(), 'welcome' => 'The price is good.']);

        $this->solutionIsReady();

        Event::assertNotDispatched(DemoReady::class);
    }
}
