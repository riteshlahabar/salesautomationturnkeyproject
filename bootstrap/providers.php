<?php

use App\Providers\AppServiceProvider;
use Modules\Ai\Providers\AiServiceProvider;
use Modules\Leads\Providers\LeadsServiceProvider;
use Modules\Research\Providers\ResearchServiceProvider;

return [
    AppServiceProvider::class,
    AiServiceProvider::class,
    LeadsServiceProvider::class,
    ResearchServiceProvider::class,
];
