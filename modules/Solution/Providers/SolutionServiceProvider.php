<?php

namespace Modules\Solution\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Demo\Contracts\DemoSpecSource;
use Modules\Leads\Contracts\BusinessRowAction;
use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Leads\Contracts\BusinessUsage;
use Modules\Research\Events\OpportunityQualified;
use Modules\Solution\Filament\SolutionRowAction;
use Modules\Solution\Listeners\StartSolutionOfQualifiedBusiness;
use Modules\Solution\Services\SavedDemoSpec;
use Modules\Solution\Support\SolutionSteps;
use Modules\Solution\Support\SolutionUsage;

class SolutionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DemoSpecSource::class, SavedDemoSpec::class);
        $this->app->tag([SolutionUsage::class], BusinessUsage::class);
        $this->app->tag([SolutionRowAction::class], BusinessRowAction::class);
        $this->app->tag([SolutionSteps::class], BusinessStepSource::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'solution');
        Event::listen(OpportunityQualified::class, StartSolutionOfQualifiedBusiness::class);
    }
}
