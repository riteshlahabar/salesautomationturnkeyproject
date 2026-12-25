<?php

namespace Tests\Feature\Ai;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Data\AiRequest;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Models\AiMonthlySpend;
use Modules\Ai\Models\AiUsage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SpendingLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.api_key' => 'test-key', 'ai.monthly_limit_usd_cents' => '1']);
        Http::preventStrayRequests();
        Http::fake([config('ai.url') => Http::response([
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => '{}']],
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ])]);
    }

    #[DataProvider('unsetLimits')]
    public function test_no_limit_means_no_calls(mixed $limit): void
    {
        config(['ai.monthly_limit_usd_cents' => $limit]);

        $this->assertThrows(fn () => $this->ask(), AiLimitReached::class, 'AI_MONTHLY_LIMIT_USD_CENTS');
        Http::assertNothingSent();
        $this->assertSame(0, AiUsage::count());
    }

    /** @return array<string, array{mixed}> */
    public static function unsetLimits(): array
    {
        return ['null' => [null], 'empty' => [''], 'zero' => ['0'], 'negative' => ['-5'], 'not a whole number' => ['1.5']];
    }

    public function test_a_call_that_could_go_over_the_limit_is_not_made(): void
    {
        // The limit is 10,000,000 nano-USD; the highest cost of this call is a little over 4,000,000.
        $this->spend(6_000_000);

        $this->assertThrows(fn () => $this->ask(), AiLimitReached::class);
        Http::assertNothingSent();
        $this->assertSame(6_000_000, AiMonthlySpend::sole()->spent_nano_usd);
        $this->assertSame(0, AiUsage::count());
    }

    public function test_money_set_aside_and_not_used_is_given_back(): void
    {
        $this->spend(5_000_000);

        $this->ask();

        $this->assertSame(5_000_000 + 10 * 100 + 10 * 500, AiMonthlySpend::sole()->spent_nano_usd);
    }

    public function test_a_new_month_in_india_starts_from_zero(): void
    {
        $this->travelTo('2026-12-31 18:29:59');
        $this->spend(10_000_000);
        $this->assertThrows(fn () => $this->ask(), AiLimitReached::class);

        $this->travelTo('2026-12-31 18:30:00');
        $this->ask();

        $this->assertSame('2027-01', AiUsage::sole()->month);
    }

    private function spend(int $amount): void
    {
        AiMonthlySpend::create(['month' => now('Asia/Kolkata')->format('Y-m'), 'spent_nano_usd' => $amount]);
    }

    private function ask(): void
    {
        $schema = ['type' => 'object', 'properties' => [], 'required' => [], 'additionalProperties' => false];

        app(AiClient::class)->structured(new AiRequest('score', 'v1', 'system', 'input', $schema));
    }
}
