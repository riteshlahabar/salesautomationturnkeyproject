<?php

namespace Tests\Feature\Ai;

use GuzzleHttp\Exception\ResponseTransferException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Data\AiRequest;
use Modules\Ai\Enums\AiCallStatus;
use Modules\Ai\Exceptions\AiInvalidAnswer;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Exceptions\AiNotConfigured;
use Modules\Ai\Exceptions\AiRefused;
use Modules\Ai\Exceptions\AiRejected;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Ai\Models\AiMonthlySpend;
use Modules\Ai\Models\AiUsage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Throwable;

class ClaudeClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Sleep::fake();
        config(['ai.api_key' => 'test-key', 'ai.monthly_limit_usd_cents' => '1000']);
    }

    public function test_it_sends_the_documented_request_and_returns_the_checked_answer(): void
    {
        Http::fake([$this->url() => $this->answer('{"ok":true}', 1000, 200)]);

        $result = $this->ask();

        $this->assertSame(['ok' => true], $result->data);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-api-key', 'test-key')
            && $request->hasHeader('anthropic-version', '2026-10-21')
            && $request['model'] === 'claude-haiku-5-5'
            && $request['output_config']['format'] === ['type' => 'json_schema', 'schema' => $this->schema()]
            && $request['messages'] === [['role' => 'user', 'content' => 'input']]);
    }

    public function test_it_logs_tokens_exact_cost_model_and_prompt_version(): void
    {
        Http::fake([$this->url() => $this->answer('{"ok":true}', 1000, 200)]);

        $usage = AiUsage::findOrFail($this->ask()->usageId);

        $this->assertSame(AiCallStatus::Succeeded, $usage->status);
        $this->assertSame(['anthropic', 'claude-haiku-5-5', 'v1', 7], [$usage->provider, $usage->model, $usage->prompt_version, $usage->business_id]);
        $this->assertSame([1000, 200], [$usage->input_tokens, $usage->output_tokens]);
        $this->assertSame(1000 * 100 + 200 * 500, $usage->cost_nano_usd);
        $this->assertNotNull($usage->duration_ms);
        $this->assertSame($usage->cost_nano_usd, $this->spent());
    }

    public function test_a_long_prompt_uses_the_dearer_price(): void
    {
        Http::fake([$this->url() => $this->answer('{"ok":true}', 100001, 10)]);

        $this->ask();

        $this->assertSame(100001 * 500 + 10 * 2500, $this->spent());
    }

    public function test_another_model_in_the_settings_needs_no_code_change(): void
    {
        config(['ai.tasks.score.model' => 'claude-opus-5-6']);
        Http::fake([$this->url() => $this->answer('{"ok":true}', 10, 10)]);

        $this->ask();

        Http::assertSent(fn (Request $request): bool => $request['model'] === 'claude-opus-5-6');
        $this->assertSame(10 * 4000 + 10 * 20000, $this->spent());
    }

    public function test_it_retries_a_busy_api_and_waits_as_long_as_asked(): void
    {
        Http::fakeSequence($this->url())
            ->push(['error' => ['type' => 'rate_limit_error']], 429, ['retry-after' => '7'])
            ->push(['error' => ['type' => 'overloaded_error']], 529)
            ->pushResponse($this->answer('{"ok":true}', 10, 10));

        $usage = AiUsage::findOrFail($this->ask()->usageId);

        $this->assertSame(2, $usage->retries);
        Sleep::assertSleptTimes(2);
        Sleep::assertSlept(fn ($duration): bool => (int) $duration->totalMilliseconds === 7000);
    }

    /** @param  array<string, string>  $headers */
    #[DataProvider('failures')]
    public function test_a_failed_call_costs_nothing_and_stops_after_the_allowed_tries(int $status, string $type, array $headers, string $exception, int $calls): void
    {
        Http::fake([$this->url() => Http::response(['error' => ['type' => $type]], $status, $headers)]);

        $this->assertThrows(fn () => $this->ask(), $exception);

        Http::assertSentCount($calls);
        $this->assertSame(0, $this->spent());
        $this->assertSame(AiCallStatus::Failed, AiUsage::sole()->status);
    }

    /** @return array<string, array{int, string, array<string, string>, class-string<Throwable>, int}> */
    public static function failures(): array
    {
        return [
            'overloaded' => [529, 'overloaded_error', [], AiUnavailable::class, 3],
            'wait is too long' => [429, 'rate_limit_error', ['retry-after' => '3600'], AiUnavailable::class, 1],
            'Claude says do not retry' => [500, 'api_error', ['x-should-retry' => 'false'], AiUnavailable::class, 1],
            'wrong key' => [401, 'authentication_error', [], AiRejected::class, 1],
            'bad request' => [400, 'invalid_request_error', [], AiRejected::class, 1],
        ];
    }

    public function test_an_error_answer_that_breaks_off_is_logged_as_failed(): void
    {
        Http::fake([$this->url() => fn (Request $request) => Create::rejectionFor(
            new ResponseTransferException('Broken off', $request->toPsrRequest(), new Response(503)),
        )]);

        $this->assertThrows(fn () => $this->ask(), AiUnavailable::class);

        Http::assertSentCount(3);
        $this->assertSame([AiCallStatus::Failed, 0], [AiUsage::sole()->status, $this->spent()]);
    }

    public function test_changed_capital_letters_in_a_fixed_value_are_put_right_and_not_paid_twice(): void
    {
        Http::fake([$this->url() => $this->answer('{"level":"High"}', 10, 10)]);
        $schema = ['type' => 'object', 'properties' => ['level' => ['type' => 'string', 'enum' => ['high']]], 'required' => ['level'], 'additionalProperties' => false];

        $result = app(AiClient::class)->structured(new AiRequest('score', 'v1', 'system', 'input', $schema));

        $this->assertSame(['level' => 'high'], $result->data);
        Http::assertSentCount(1);
    }

    public function test_the_spend_limit_of_the_claude_account_is_not_retried(): void
    {
        Http::fake([$this->url() => Http::response(['error' => [
            'type' => 'rate_limit_error',
            'details' => ['error_code' => 'enforced_spend_limit_reached'],
        ]], 429)]);

        $this->assertThrows(fn () => $this->ask(), AiLimitReached::class);
        Http::assertSentCount(1);
    }

    public function test_a_connection_that_was_never_made_is_retried(): void
    {
        Http::fake([$this->url() => Http::failedConnection()]);

        $this->assertThrows(fn () => $this->ask(), AiUnavailable::class);

        Http::assertSentCount(3);
        $this->assertSame(0, $this->spent());
    }

    public function test_a_timeout_is_not_repeated_and_stays_counted_in_full(): void
    {
        Http::fake([$this->url() => Http::failedConnection('cURL error 28: Operation timed out')]);

        $this->assertThrows(fn () => $this->ask(), AiUnavailable::class);

        Http::assertSentCount(1);
        $this->assertSame(AiCallStatus::Unknown, AiUsage::sole()->status);
        $this->assertGreaterThan(0, $this->spent());
        $this->assertSame(AiUsage::sole()->cost_nano_usd, $this->spent());
    }

    public function test_a_refusal_is_reported_and_not_asked_again(): void
    {
        Http::fake([$this->url() => Http::response([
            'stop_reason' => 'refusal',
            'stop_details' => ['type' => 'refusal', 'category' => 'cyber'],
            'content' => [],
            'usage' => ['input_tokens' => 50, 'output_tokens' => 0],
        ])]);

        $this->assertThrows(fn () => $this->ask(), AiRefused::class, 'cyber');
        Http::assertSentCount(1);
        $this->assertSame(5000, $this->spent());
    }

    public function test_a_cut_off_answer_is_asked_again_with_double_the_room(): void
    {
        Http::fakeSequence($this->url())
            ->pushResponse($this->answer('{"ok":', 10, 8000, 'max_tokens'))
            ->pushResponse($this->answer('{"ok":true}', 10, 9000));

        $this->assertSame(['ok' => true], $this->ask()->data);

        $sent = Http::recorded()->map(fn (array $pair): int => $pair[0]['max_tokens'])->all();
        $this->assertSame([8000, 16000], $sent);
        $this->assertSame([AiCallStatus::CutOff, AiCallStatus::Succeeded], AiUsage::orderBy('id')->get()->pluck('status')->all());
    }

    public function test_an_answer_that_never_fits_the_schema_is_not_returned(): void
    {
        Http::fakeSequence($this->url())
            ->pushResponse($this->answer('{"ok":"yes"}', 10, 10))
            ->pushResponse($this->answer('', 10, 10, 'schema_enforcement_failed'));

        $this->assertThrows(fn () => $this->ask(), AiInvalidAnswer::class);

        Http::assertSentCount(2);
        $this->assertSame(2 * (10 * 100 + 10 * 500), $this->spent());
    }

    public function test_a_missing_key_is_a_clear_error_and_no_call(): void
    {
        config(['ai.api_key' => ' ']);
        Http::fake();

        $this->assertThrows(fn () => $this->ask(), AiNotConfigured::class, 'ANTHROPIC_API_KEY');
        Http::assertNothingSent();
    }

    public function test_a_model_without_a_price_is_a_clear_error_and_no_call(): void
    {
        config(['ai.tasks.score.model' => 'claude-new']);
        Http::fake();

        $this->assertThrows(fn () => $this->ask(), AiNotConfigured::class, 'claude-new');
        Http::assertNothingSent();
    }

    private function ask()
    {
        return app(AiClient::class)->structured(new AiRequest('score', 'v1', 'system', 'input', $this->schema(), 7));
    }

    /** @return array<string, mixed> */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['ok' => ['type' => 'boolean']],
            'required' => ['ok'],
            'additionalProperties' => false,
        ];
    }

    private function answer(string $text, int $input, int $output, string $stopReason = 'end_turn')
    {
        return Http::response([
            'stop_reason' => $stopReason,
            'content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => $text]],
            'usage' => ['input_tokens' => $input, 'output_tokens' => $output],
        ]);
    }

    private function url(): string
    {
        return config('ai.url');
    }

    private function spent(): int
    {
        return AiMonthlySpend::sole()->spent_nano_usd;
    }
}
