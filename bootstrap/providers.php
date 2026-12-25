<?php

use App\Providers\AppServiceProvider;
use Modules\Ai\Providers\AiServiceProvider;
use Modules\Leads\Providers\LeadsServiceProvider;

return [
    AppServiceProvider::class,
    AiServiceProvider::class,
    LeadsServiceProvider::class,
];
