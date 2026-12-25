<?php

namespace Tests\Feature\Research;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\Research\Web\HostResolver;

/** A pretend internet: names and pages come from arrays and nothing leaves this computer. */
trait FakesWebsite
{
    /**
     * @param  array<string, mixed>  $pages  Full address => HTML or a response
     * @param  array<string, list<list<string>>>  $dns  Host => the answer to each lookup; the last one repeats
     */
    protected function fakeWebsite(array $pages, array $dns = []): void
    {
        Sleep::fake();
        Http::preventStrayRequests();
        Http::fake([
            ...array_map(fn (mixed $page): mixed => is_string($page) ? Http::response($page, 200, ['Content-Type' => 'text/html; charset=utf-8']) : $page, $pages),
            '*' => Http::response('', 404),
        ]);

        $this->app->instance(HostResolver::class, new class($dns) implements HostResolver
        {
            /** @param  array<string, list<list<string>>>  $dns */
            public function __construct(private array $dns) {}

            public function addresses(string $host): array
            {
                $answers = $this->dns[$host] ?? [['93.184.216.34']];

                if (count($answers) > 1) {
                    array_shift($this->dns[$host]);
                }

                return $answers[0];
            }
        });
    }

    /** @return list<string> */
    protected function openedAddresses(): array
    {
        return Http::recorded()->map(fn (array $pair): string => $pair[0]->url())->all();
    }
}
