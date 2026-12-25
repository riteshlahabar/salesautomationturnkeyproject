<?php

namespace Modules\Demo\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Demo\Filament\DemoRowAction;
use Modules\Demo\Listeners\StartDemoOfReadySolution;
use Modules\Demo\Support\DemoSteps;
use Modules\Leads\Contracts\BusinessRowAction;
use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Solution\Events\SolutionReady;

class DemoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/demo.php', 'demo');
        $this->app->tag([DemoRowAction::class], BusinessRowAction::class);
        $this->app->tag([DemoSteps::class], BusinessStepSource::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'demo');
        Event::listen(SolutionReady::class, StartDemoOfReadySolution::class);
    }
}
