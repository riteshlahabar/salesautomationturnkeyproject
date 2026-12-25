<?php

namespace Tests\Feature\Research;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Testing\FakeAiClient;
use Modules\Leads\Models\Business;
use Modules\Research\Events\OpportunityQualified;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Prompts\ScorePrompt;
use Tests\TestCase;

abstract class ResearchTestCase extends TestCase
{
    use FakesWebsite, RefreshDatabase;

    protected FakeAiClient $ai;

    protected const PAGE = <<<'HTML'
        <html><head><title>Asha Dairy</title><meta name="viewport" content="width=device-width"></head><body>
        <h1>Asha Dairy</h1><p>We supply milk to 1,200 homes in Pune every morning since 1998.</p>
        <p>Orders are taken on the phone and written in a book by our staff before six in the evening.</p>
        <p>Unlike Gokul Dairy we deliver on Sundays also, and we opened two new shops this year in Kothrud and Baner.</p>
        <a href="https://www.facebook.com/ashadairy">Facebook</a><a href="tel:+910000000000">Call</a></body></html>
        HTML;

    protected function setUp(): void
    {
        parent::setUp();

        config(['research.website.max_pages' => 1]);
        Event::fake([OpportunityQualified::class]);
        $this->ai = new FakeAiClient;
        $this->app->instance(AiClient::class, $this->ai);
        $this->fakeWebsite(['https://asha.in/' => self::PAGE]);
    }

    /** @param  array<string, mixed>  $details */
    protected function business(array $details = []): Business
    {
        return Business::create([
            'business_name' => 'Asha Dairy',
            'contact_person' => 'Secret Person',
            'mobile' => '9000000001',
            'email' => 'secret@asha.in',
            'website' => 'https://asha.in',
            'business_type' => 'Dairy',
            'city_village' => 'Pune',
            ...$details,
        ]);
    }

    /** @return array<string, string> */
    protected function fact(string $topic, string $statement, string $quote): array
    {
        return ['topic' => $topic, 'statement' => $statement, 'page' => 'P1', 'quote' => $quote, 'confidence' => 'high'];
    }

    /**
     * @param  list<string>  $basis
     * @return array<string, mixed>
     */
    protected function conclusion(string $topic, string $statement, array $basis): array
    {
        return ['topic' => $topic, 'statement' => $statement, 'basis' => $basis, 'confidence' => 'high'];
    }

    /**
     * @param  list<string>  $basis
     * @return array<string, mixed>
     */
    protected function opportunity(array $basis): array
    {
        return [
            'category' => 'business_automation',
            'title' => 'Milk order app',
            'description' => 'Takes daily orders.',
            'rationale' => 'Orders are written by hand.',
            'impact' => 'Fewer mistakes.',
            'basis' => $basis,
            'confidence' => 'high',
        ];
    }

    /**
     * @param  list<string>  $basis
     * @param  array<string, array<string, mixed>>  $changes
     * @return array<string, array<string, mixed>>
     */
    protected function parts(int $points, array $basis, array $changes = []): array
    {
        $part = ['reason' => 'Because.', 'basis' => $basis, 'points' => $points];

        return array_replace(array_map(fn (): array => $part, ScorePrompt::PARTS), $changes);
    }

    protected function answerEverything(int $points = 90): void
    {
        $this->ai
            ->willAnswer('extract', ['facts' => [$this->fact('products_services', 'It supplies milk.', 'We supply milk to 1,200 homes')]])
            ->willAnswer('research', ['conclusions' => [], 'opportunities' => [$this->opportunity(['U'])], 'conflicts' => []])
            ->willAnswer('score', $this->parts($points, ['U']));
    }

    protected function dossier(): ResearchDossier
    {
        return ResearchDossier::query()->sole();
    }
}
