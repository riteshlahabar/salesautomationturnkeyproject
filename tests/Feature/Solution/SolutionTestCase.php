<?php

namespace Tests\Feature\Solution;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Testing\FakeAiClient;
use Modules\Catalogue\Enums\Readiness;
use Modules\Catalogue\Models\Component;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Catalogue\Models\Service;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Research\Events\OpportunityQualified;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Models\TechnologyOpportunity;
use Modules\Solution\Events\SolutionReady;
use Modules\Solution\Models\Solution;
use Modules\Solution\Models\SolutionModule;
use Tests\TestCase;

abstract class SolutionTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakeAiClient $ai;

    protected Business $business;

    protected ResearchDossier $dossier;

    protected ResearchClaim $claim;

    protected TechnologyOpportunity $opportunity;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([SolutionReady::class]);
        $this->ai = new FakeAiClient;
        $this->app->instance(AiClient::class, $this->ai);
        // Business::create fires no BusinessAdded, so no research starts.
        $this->business = Business::create(['business_name' => 'Asha Dairy', 'mobile' => '9000000001', 'city_village' => 'Pune']);
        $this->dossier = $this->newDossier();
    }

    protected function newDossier(int $version = 1, bool $isQualified = true, int $potential = 50): ResearchDossier
    {
        $dossier = ResearchDossier::create([
            'business_id' => $this->business->id,
            'version' => $version,
            'status' => DossierStatus::Completed,
            'limitations' => [],
            'completed_at' => now(),
        ]);
        $this->claim = $dossier->claims()->create([
            'section' => 'workflows',
            'topic' => 'workflow',
            'statement' => 'Orders for 1,200 homes are written in a book.',
            'kind' => 'verified_fact',
            'confidence' => 'high',
        ]);
        $this->opportunity = $this->opportunity(OpportunityCategory::Crm, $dossier);
        $dossier->score()->create([
            'total' => 80,
            'category' => 'high_priority',
            'confidence' => 'high',
            'explanation' => 'Good.',
            'next_action' => 'Prepare a solution and a price.',
            'is_qualified' => $isQualified,
            'dimensions' => [['name' => 'business_potential', 'points' => $potential]],
        ]);

        return $dossier;
    }

    protected function opportunity(OpportunityCategory $category, ?ResearchDossier $dossier = null): TechnologyOpportunity
    {
        return ($dossier ?? $this->dossier)->opportunities()->create([
            'category' => $category,
            'title' => 'An opportunity',
            'description' => 'It helps.',
            'rationale' => 'Orders are written by hand.',
            'impact' => 'Fewer mistakes.',
            'kind' => 'inference',
            'confidence' => 'medium',
            'evidence_claim_ids' => [$this->claim->id],
        ]);
    }

    protected function minimumPrice(string $solution = 'CRM / ERP', int $rupees = 200_000): MinimumPrice
    {
        return MinimumPrice::factory()->create(['solution' => $solution, 'minimum_price_paise' => $rupees * 100]);
    }

    protected function catalogueComponent(Readiness $readiness, string $name = 'Order book'): Component
    {
        return Component::factory()->create(['name' => $name, 'readiness' => $readiness]);
    }

    protected function service(): Service
    {
        return Service::factory()->create(['name' => 'Custom software']);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function module(array $changes = []): array
    {
        return [
            'name' => 'Order management',
            'description' => 'Staff enter and follow every order.',
            'needs' => ['N1'],
            'service' => '',
            'component' => '',
            'fit' => 'new_work',
            'integrations' => [],
            'hours' => ['developer' => 100, 'designer' => 20, 'tester' => 20, 'project_manager' => 10],
            ...$changes,
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function optionalModule(array $changes = []): array
    {
        return $this->module(['name' => 'Festival offers', 'description' => 'Sends offers.', 'minimum_prices' => [], ...$changes]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function need(array $changes = []): array
    {
        return [
            'id' => 'N1',
            'title' => 'Orders without a paper book',
            'description' => 'Orders get lost.',
            'opportunities' => ["O{$this->opportunity->id}"],
            'basis' => ["C{$this->claim->id}"],
            ...$changes,
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function answer(array $changes = []): array
    {
        return [
            'title' => 'Order system for Asha Dairy',
            'summary' => 'One place for all orders.',
            'needs' => [$this->need()],
            'modules' => [$this->module()],
            'optional_modules' => [],
            'minimum_prices' => [],
            'complexity' => 'medium',
            'complexity_reason' => 'Several users.',
            'risks' => [['kind' => 'risk', 'text' => 'Staff may keep using the book.']],
            'assumptions' => ['Staff have phones.'],
            'unrealistic_features' => [],
            'impacts' => [],
            'demo' => [
                'title' => 'Asha Dairy orders',
                'summary' => 'See all orders.',
                'screens' => [['name' => 'Orders', 'purpose' => 'Follow orders.', 'elements' => ['Table of orders']]],
                'workflows' => [['name' => 'New order', 'steps' => ['Open the form', 'Save it']]],
                'simulated' => ['Sending messages'],
            ],
            ...$changes,
        ];
    }

    /** @param  array<string, mixed>  $changes */
    protected function solve(array $changes = []): Solution
    {
        $this->ai->willAnswer('solution', $this->answer($changes));
        $this->qualify();

        return $this->solution();
    }

    protected function qualify(): void
    {
        event(new OpportunityQualified($this->business->id));
    }

    protected function solution(): Solution
    {
        return Solution::query()->orderByDesc('version')->firstOrFail();
    }

    protected function soleModule(): SolutionModule
    {
        return SolutionModule::query()->sole();
    }

    protected function assertFlagged(string $kind, string $text, Solution $solution): void
    {
        $texts = collect($solution->flags)->where('kind', $kind)->pluck('text')->implode("\n");

        $this->assertStringContainsString($text, $texts);
    }
}
