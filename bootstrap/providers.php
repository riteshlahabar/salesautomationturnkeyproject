<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use Modules\Access\Providers\AccessServiceProvider;
use Modules\Ai\Providers\AiServiceProvider;
use Modules\Audit\Providers\AuditServiceProvider;
use Modules\Catalogue\Providers\CatalogueServiceProvider;
use Modules\Dashboard\Providers\DashboardServiceProvider;
use Modules\Demo\Providers\DemoServiceProvider;
use Modules\Health\Providers\HealthServiceProvider;
use Modules\IntentScore\Providers\IntentScoreServiceProvider;
use Modules\Leads\Providers\LeadsServiceProvider;
use Modules\Proposal\Providers\ProposalServiceProvider;
use Modules\Research\Providers\ResearchServiceProvider;
use Modules\Shared\Providers\SharedServiceProvider;
use Modules\Solution\Providers\SolutionServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    AuditServiceProvider::class,
    AccessServiceProvider::class,
    CatalogueServiceProvider::class,
    AiServiceProvider::class,
    LeadsServiceProvider::class,
    ResearchServiceProvider::class,
    IntentScoreServiceProvider::class,
    SolutionServiceProvider::class,
    DemoServiceProvider::class,
    ProposalServiceProvider::class,
    DashboardServiceProvider::class,
    HealthServiceProvider::class,
    AdminPanelProvider::class,
];
