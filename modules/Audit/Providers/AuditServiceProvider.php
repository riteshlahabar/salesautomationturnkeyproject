<?php

namespace Modules\Audit\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Audit\Listeners\RecordImport;
use Modules\Audit\Listeners\RecordSignIns;
use Modules\Shared\Events\SheetImported;

class AuditServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        Event::subscribe(RecordSignIns::class);
        Event::listen(SheetImported::class, RecordImport::class);
    }
}
