<?php

namespace Tests\Feature\FullFlow;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** The IntentScore portal as docs/private-api.md describes it: one proposal for each external id. */
class PilotPortal
{
    public const string ADDRESS = 'https://portal.test';

    /** @var array<string, array<string, mixed>> The newest data of each proposal, by external id */
    public array $proposals = [];

    /** @var list<array<string, mixed>> Every sending that arrived */
    public array $received = [];

    /** @var array<string, array<string, mixed>> Numbers by external id */
    public array $numbers = [];

    /** @var list<array<string, mixed>> */
    private array $events = [];

    /** @var list<callable|PromiseInterface> */
    private array $instead = [];

    /** The next request gets this in place of a good answer. */
    public function willFail(callable|PromiseInterface ...$responses): static
    {
        array_push($this->instead, ...$responses);

        return $this;
    }

    public function isWellAgain(): void
    {
        $this->instead = [];
    }

    /** @param  array<string, mixed>  $changes */
    public function happens(string $externalId, string $type, array $changes = []): void
    {
        $prefix = $type === 'meeting_booked' ? 'booking-' : 'event-';
        $this->events[] = [
            'id' => $prefix.(count($this->events) + 1), 'external_id' => $externalId, 'type' => $type, 'section' => null, 'label' => null,
            'duration_ms' => null, 'booking' => null, 'occurred_at' => now()->toIso8601String(), ...$changes,
        ];
    }

    public function __invoke(Request $request): mixed
    {
        $instead = array_shift($this->instead);

        if ($instead !== null) {
            return is_callable($instead) ? $instead($request) : $instead;
        }

        $path = (string) parse_url($request->url(), PHP_URL_PATH);

        return match (true) {
            $request->method() === 'POST' => $this->store($request->data()),
            str_ends_with($path, '/events') => $this->events((int) ($request->data()['after'] ?? 0)),
            default => $this->show(basename($path)),
        };
    }

    /** @param  array<string, mixed>  $data */
    public function store(array $data): PromiseInterface
    {
        $isNew = ! isset($this->proposals[$data['external_id']]);
        $this->received[] = $data;
        $this->proposals[$data['external_id']] = $data;

        return Http::response(['data' => $this->proposal($data['external_id'])], $isNew ? 201 : 200);
    }

    private function events(int $after): PromiseInterface
    {
        return Http::response(['data' => array_slice($this->events, $after), 'next_after' => count($this->events).'-0', 'has_more' => false]);
    }

    private function show(string $externalId): PromiseInterface
    {
        return isset($this->proposals[$externalId])
            ? Http::response(['data' => [...$this->proposal($externalId), 'status' => 'published', ...$this->numbers[$externalId]]])
            : Http::response(['message' => 'No proposal with this external id.'], 404);
    }

    /** @return array<string, mixed> */
    private function proposal(string $externalId): array
    {
        $place = array_search($externalId, array_keys($this->proposals), true) + 1;

        return ['id' => $place, 'external_id' => $externalId, 'reference' => "TK-000{$place}", 'url' => self::ADDRESS."/{$place}/client"];
    }
}
