<?php

namespace Modules\Audit\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Audit\Actions\CleanUpTechnicalRecords;
use Modules\Audit\Console\CleanUpCommand;
use Modules\Audit\Contracts\TechnicalRecords;
use Modules\Audit\Listeners\RecordImport;
use Modules\Audit\Listeners\RecordSignIns;
use Modules\Audit\Repositories\OldSignIns;
use Modules\Shared\Events\SheetImported;

class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/retention.php', 'retention');
        $this->app->tag([OldSignIns::class], TechnicalRecords::class);
        $this->app->when(CleanUpTechnicalRecords::class)->needs('$kinds')->giveTagged(TechnicalRecords::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        Event::subscribe(RecordSignIns::class);
        Event::listen(SheetImported::class, RecordImport::class);

        $this->commands([CleanUpCommand::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(CleanUpCommand::class)->dailyAt('02:30')->timezone('Asia/Kolkata')->withoutOverlapping();
        });
    }
}
