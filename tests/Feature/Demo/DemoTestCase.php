<?php

namespace Tests\Feature\Demo;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Testing\FakeAiClient;
use Modules\Demo\Contracts\DemoSpecSource;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Models\Demo;
use Modules\Leads\Events\BusinessAdded;
use Modules\Leads\Models\Business;
use Modules\Solution\Events\SolutionReady;
use Tests\PanelTestCase;

abstract class DemoTestCase extends PanelTestCase
{
    protected const SOLUTION = 7;

    protected FakeAiClient $ai;

    protected Business $business;

    protected DemoSpec $spec;

    /** How often the design was asked for. */
    protected int $specsRead = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Event::forget(BusinessAdded::class);
        Storage::fake('local');
        $this->ai = new FakeAiClient;
        $this->app->instance(AiClient::class, $this->ai);
        $this->business = Business::factory()->create(['business_name' => 'Asha Dairy', 'business_type' => 'Dairy']);
        $this->spec = DemoContent::spec(self::SOLUTION, $this->business->id);
        $this->app->instance(DemoSpecSource::class, $this->specSource());
    }

    protected function solutionIsReady(): void
    {
        event(new SolutionReady(self::SOLUTION));
    }

    protected function demo(): Demo
    {
        return Demo::query()->sole();
    }

    private function specSource(): DemoSpecSource
    {
        return new class(function (): DemoSpec {
            $this->specsRead++;

            return $this->spec;
        }) implements DemoSpecSource
        {

            public function __construct(private readonly \Closure $spec) {}

            public function forSolution(int $solutionId): DemoSpec
            {
                return ($this->spec)();
            }
        };
    }
}
