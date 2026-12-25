<?php

namespace Modules\IntentScore\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\IntentScore\Console\PullEngagementCommand;
use Modules\IntentScore\Services\PortalSettings;

class IntentScoreServiceProvider extends ServiceProvider
{
    /** After a crash the next run starts at the latest after this time. */
    private const int LONGEST_RUN_MINUTES = 30;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/intentscore.php', 'intentscore');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->commands([PullEngagementCommand::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(PullEngagementCommand::class)
                ->everyFiveMinutes()
                ->withoutOverlapping(self::LONGEST_RUN_MINUTES)
                ->skip(fn (): bool => $this->app->make(PortalSettings::class)->isSwitchedOff());
        });
    }
}
