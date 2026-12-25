<?php

namespace Modules\Research\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Leads\Contracts\BusinessRowAction;
use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Leads\Events\BusinessAdded;
use Modules\Research\Filament\ResearchRowAction;
use Modules\Research\Listeners\StartResearchOfNewBusiness;
use Modules\Research\Support\ResearchSteps;
use Modules\Research\Web\DnsHostResolver;
use Modules\Research\Web\HostResolver;

class ResearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/research.php', 'research');
        $this->app->bind(HostResolver::class, DnsHostResolver::class);
        $this->app->tag([ResearchRowAction::class], BusinessRowAction::class);
        $this->app->tag([ResearchSteps::class], BusinessStepSource::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'research');
        Event::listen(BusinessAdded::class, StartResearchOfNewBusiness::class);
    }
}
