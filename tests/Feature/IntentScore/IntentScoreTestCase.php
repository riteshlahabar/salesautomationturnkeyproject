<?php

namespace Tests\Feature\IntentScore;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\IntentScore\Data\ProposalToPublish;
use Modules\IntentScore\Models\SentProposal;
use Modules\IntentScore\Repositories\SentProposalRepository;
use Modules\IntentScore\Services\ProposalPublisher;
use Tests\TestCase;

abstract class IntentScoreTestCase extends TestCase
{
    use RefreshDatabase;

    protected const string TOKEN = 'secret-test-token';

    protected const string API = 'https://portal.test/api/v1/';

    protected function setUp(): void
    {
        parent::setUp();

        config(['intentscore.url' => 'https://portal.test/', 'intentscore.token' => self::TOKEN]);
        Http::preventStrayRequests();
        Sleep::fake();
    }

    /** @param  array<string, mixed>  $details */
    protected function proposal(int $version = 1, int $essentials = 1_550_000, int $plus = 12_500_000, array $details = [], string $html = '<!DOCTYPE html><p>नमस्ते</p>'): ProposalToPublish
    {
        return new ProposalToPublish(7, $version, 'Bark & Bath', $essentials, $plus, $html, $details);
    }

    protected function publish(int $version = 1): mixed
    {
        return app(ProposalPublisher::class)->publish($this->proposal($version));
    }

    /** @param  array<string, mixed>  $changes */
    protected function publishedAnswer(array $changes = []): array
    {
        return ['data' => [...['id' => 37, 'external_id' => 'proposal-7', 'reference' => 'TK-0035', 'url' => 'https://portal.test/35/bark-bath'], ...$changes]];
    }

    /** @param  array<string, mixed>  $changes */
    protected function engagementAnswer(array $changes = []): array
    {
        return $this->publishedAnswer([...[
            'status' => 'published', 'intent_score' => 30, 'intent_level' => 'INTERESTED', 'visits' => 3, 'repeat_visits' => 1,
            'active_seconds' => 95, 'section_seconds' => ['pricing' => 16], 'cta_clicks' => 2, 'bookings' => [],
            'last_activity_at' => '2026-12-23T09:01:00+05:30',
        ], ...$changes]);
    }

    /** @param  array<string, mixed>  $changes */
    protected function eventRow(string $id, array $changes = []): array
    {
        return [...[
            'id' => $id, 'external_id' => 'proposal-7', 'type' => 'cta_clicked', 'section' => null, 'label' => 'Book a meeting',
            'duration_ms' => null, 'booking' => null, 'occurred_at' => '2026-12-23T09:01:00+05:30',
        ], ...$changes];
    }

    protected function bookingRow(string $id = 'booking-1'): array
    {
        return $this->eventRow($id, [
            'type' => 'meeting_booked',
            'label' => null,
            'booking' => ['name' => 'Asha', 'whatsapp' => '+91 98765 43210', 'starts_at' => '2026-12-24T11:00:00+05:30'],
        ]);
    }

    /** @param  list<array<string, mixed>>  $rows */
    protected function page(array $rows, string $next, bool $hasMore = false): array
    {
        return ['data' => $rows, 'next_after' => $next, 'has_more' => $hasMore];
    }

    /** @param  array<int, string>  $versions  Version => time it was sent */
    protected function sentProposal(int $proposalId = 7, array $versions = [1 => '2026-12-20 00:00:00']): SentProposal
    {
        $proposal = app(SentProposalRepository::class)->forProposal($proposalId);

        foreach ($versions as $version => $sentAt) {
            $proposal->versions()->create(['version' => $version, 'sent_at' => $sentAt]);
        }

        return $proposal;
    }
}
