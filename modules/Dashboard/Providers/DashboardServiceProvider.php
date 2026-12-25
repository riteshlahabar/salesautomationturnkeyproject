<?php

namespace Modules\Dashboard\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Dashboard\Listeners\SaveEngagementAlert;
use Modules\IntentScore\Events\HighInterestReached;
use Modules\IntentScore\Events\MeetingBooked;

class DashboardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dashboard.php', 'dashboard');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'dashboard');
        Event::listen([MeetingBooked::class, HighInterestReached::class], SaveEngagementAlert::class);
    }
}
