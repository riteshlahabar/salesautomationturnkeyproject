<?php

namespace Modules\Leads\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Leads\Actions\DeleteBusiness;
use Modules\Leads\Contracts\BusinessUsage;

class LeadsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/leads.php', 'leads');
        $this->app->when(DeleteBusiness::class)->needs('$usages')->giveTagged(BusinessUsage::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
