<?php

namespace Modules\Access\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Access\Console\CreateFirstAdministrator;

class AccessServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->commands([CreateFirstAdministrator::class]);
    }
}
