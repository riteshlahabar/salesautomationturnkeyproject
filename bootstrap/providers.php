<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use Modules\Access\Providers\AccessServiceProvider;
use Modules\Audit\Providers\AuditServiceProvider;
use Modules\Catalogue\Providers\CatalogueServiceProvider;
use Modules\Leads\Providers\LeadsServiceProvider;
use Modules\Shared\Providers\SharedServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    AuditServiceProvider::class,
    AccessServiceProvider::class,
    CatalogueServiceProvider::class,
    LeadsServiceProvider::class,
    AdminPanelProvider::class,
];
