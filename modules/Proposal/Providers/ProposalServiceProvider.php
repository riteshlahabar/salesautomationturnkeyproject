<?php

namespace Modules\Proposal\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Demo\Events\DemoReady;
use Modules\IntentScore\Contracts\ProposalBusinesses;
use Modules\IntentScore\Contracts\ProposalSource;
use Modules\Leads\Contracts\BusinessUsage;
use Modules\Proposal\Listeners\RenewProposalAfterPriceChange;
use Modules\Proposal\Listeners\StartProposalOfReadyDemo;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Proposal\Services\ApprovedProposals;
use Modules\Proposal\Support\ProposalUsage;
use Modules\Solution\Models\PriceCalculation;

class ProposalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProposalSource::class, ApprovedProposals::class);
        $this->app->bind(ProposalBusinesses::class, ProposalRepository::class);
        $this->app->tag([ProposalUsage::class], BusinessUsage::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'proposal');
        Event::listen(DemoReady::class, StartProposalOfReadyDemo::class);
        Event::listen('eloquent.created: '.PriceCalculation::class, RenewProposalAfterPriceChange::class);
    }
}
