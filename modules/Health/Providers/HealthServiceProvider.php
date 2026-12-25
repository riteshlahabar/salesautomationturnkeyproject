<?php

namespace Modules\Health\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\Looping;
use Illuminate\Queue\Events\WorkerStopping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Health\Checks\BackupCheck;
use Modules\Health\Checks\DatabaseCheck;
use Modules\Health\Checks\DiskCheck;
use Modules\Health\Checks\FailedJobsCheck;
use Modules\Health\Checks\WaitingJobsCheck;
use Modules\Health\Checks\WorkerCheck;
use Modules\Health\Console\CheckHealthCommand;
use Modules\Health\Contracts\HealthCheck;
use Modules\Health\Services\WorkerPulse;

class HealthServiceProvider extends ServiceProvider
{
    private const array CHECKS = [
        DatabaseCheck::class,
        WaitingJobsCheck::class,
        WorkerCheck::class,
        FailedJobsCheck::class,
        DiskCheck::class,
        BackupCheck::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/health.php', 'health');
        $this->app->singleton(WorkerPulse::class);
        $this->app->tag(self::CHECKS, HealthCheck::class);
        $this->app->when(CheckHealthCommand::class)->needs('$checks')->giveTagged(HealthCheck::class);
    }

    public function boot(): void
    {
        $this->commands([CheckHealthCommand::class]);
        Event::listen(Looping::class, [WorkerPulse::class, 'looking']);
        Event::listen(JobProcessing::class, [WorkerPulse::class, 'working']);
        Event::listen(WorkerStopping::class, [WorkerPulse::class, 'stopping']);

        // A problem is written to the daily log, so it can be seen since when it is there.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(CheckHealthCommand::class)->everyFifteenMinutes();
        });
    }
}
