<?php

namespace Tests\Feature\Leads;

use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\DossierStatus;
use Modules\Solution\Enums\SolutionStatus;
use Tests\Feature\Dashboard\DashboardTestCase;

/** What the real modules answer when `leads:refresh-status` asks how far businesses already are. */
class ExistingBusinessesTest extends DashboardTestCase
{
    public function test_each_business_gets_the_furthest_step_the_modules_have_saved(): void
    {
        $this->business('Not researched');
        $this->research($this->business('Failed'), DossierStatus::Failed, null);
        $this->research($this->business('Low'), score: 30);
        $this->research($this->business('Good'), score: 80);

        $waiting = $this->research($this->business('Waiting for a person'), score: 80);
        $this->solution($waiting, SolutionStatus::NeedsPerson);
        $this->solution($this->research($this->business('Solved'), score: 80));
        $this->demo($this->solution($this->research($this->business('Shown'), score: 80)));

        $again = $this->business('Low after new research');
        $this->demo($this->solution($this->research($again, score: 80)));
        $this->research($again, version: 2, score: 20);

        $this->artisan('leads:refresh-status')->expectsOutput('Businesses with a new status: 6.')->assertSuccessful();
        $this->artisan('leads:refresh-status')->expectsOutput('Businesses with a new status: 0.')->assertSuccessful();

        $this->assertEquals([
            'Not researched' => BusinessStatus::Added,
            'Failed' => BusinessStatus::Added,
            'Low' => BusinessStatus::NotQualified,
            'Good' => BusinessStatus::Qualified,
            'Waiting for a person' => BusinessStatus::Qualified,
            'Solved' => BusinessStatus::SolutionReady,
            'Shown' => BusinessStatus::DemoReady,
            'Low after new research' => BusinessStatus::DemoReady,
        ], Business::query()->pluck('status', 'business_name')->all());
    }
}
