<?php

namespace Modules\Research\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Leads\Events\BusinessAdded;
use Modules\Research\Listeners\StartResearchOfNewBusiness;
use Modules\Research\Web\DnsHostResolver;
use Modules\Research\Web\HostResolver;

class ResearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/research.php', 'research');
        $this->app->bind(HostResolver::class, DnsHostResolver::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        Event::listen(BusinessAdded::class, StartResearchOfNewBusiness::class);
    }
}
