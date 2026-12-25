<?php

namespace Modules\Ai\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Repositories\OldAiRuns;
use Modules\Ai\Services\ClaudeClient;
use Modules\Audit\Contracts\TechnicalRecords;

class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai.php', 'ai');
        $this->app->bind(AiClient::class, ClaudeClient::class);
        $this->app->tag([OldAiRuns::class], TechnicalRecords::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
