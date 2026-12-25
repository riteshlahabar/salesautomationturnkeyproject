<?php

namespace Tests\Feature\IntentScore;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Modules\IntentScore\Exceptions\PortalException;
use Modules\IntentScore\Exceptions\PortalInvalidAnswer;
use Modules\IntentScore\Exceptions\PortalNotConfigured;
use Modules\IntentScore\Exceptions\PortalTokenRefused;
use Modules\IntentScore\Exceptions\PortalUnavailable;
use Modules\IntentScore\Exceptions\ProposalDeletedInPortal;
use Modules\IntentScore\Exceptions\ProposalNotInPortal;
use Modules\IntentScore\Exceptions\ProposalRefused;
use Modules\IntentScore\Services\PortalClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

class PortalConnectionTest extends IntentScoreTestCase
{
    #[DataProvider('wrongSettings')]
    public function test_wrong_settings_give_a_clear_error_and_send_nothing(?string $url, ?string $token, string $message): void
    {
        config(['intentscore.url' => $url, 'intentscore.token' => $token]);
        Http::fake();

        $error = $this->errorOf(fn () => app(PortalClient::class)->events(null));

        $this->assertInstanceOf(PortalNotConfigured::class, $error);
        $this->assertStringContainsString($message, $error->getMessage());
        Http::assertNothingSent();
    }

    public static function wrongSettings(): array
    {
        return [
            'no address' => [null, 'abc', 'INTENTSCORE_URL is missing'],
            'no token' => ['https://portal.test', '', 'INTENTSCORE_TOKEN'],
            'token with a line break' => ['https://portal.test', "abc\ndef", 'INTENTSCORE_TOKEN'],
            'not secure' => ['http://portal.test', 'abc', 'https://'],
            'looks like localhost' => ['http://localhost.portal.test', 'abc', 'https://'],
            'user in the address' => ['http://localhost@portal.test', 'abc', 'not a correct address'],
            'no scheme' => ['portal.test', 'abc', 'not a correct address'],
            'other scheme' => ['ftp://localhost', 'abc', 'https://'],
        ];
    }

    public function test_plain_http_is_allowed_on_this_computer(): void
    {
        config(['intentscore.url' => 'http://127.0.0.1:8024']);
        Http::fake(['http://127.0.0.1:8024/api/v1/events' => Http::response($this->page([], '0-0'))]);

        $this->assertSame('0-0', app(PortalClient::class)->events(null)->nextAfter);
    }

    public function test_the_token_goes_in_the_header_only(): void
    {
        Http::fake([self::API.'*' => Http::response($this->page([], '9-0'))]);

        app(PortalClient::class)->events('9-0');

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && $request->url() === self::API.'events?after=9-0');
    }

    public function test_a_redirect_is_not_followed(): void
    {
        Http::fake([
            self::API.'*' => Http::response('', 302, ['Location' => 'https://other.test/steal']),
            'https://other.test/*' => Http::response($this->page([], '0-0')),
        ]);

        $error = $this->errorOf(fn () => app(PortalClient::class)->events(null));

        $this->assertInstanceOf(PortalNotConfigured::class, $error);
        Http::assertSentCount(1);
    }

    /** @param  class-string<Throwable>  $class */
    #[DataProvider('errorAnswers')]
    public function test_error_answers_become_clear_results(int $status, string $class, int $requests): void
    {
        Http::fake([self::API.'*' => Http::response(['message' => 'x'], $status)]);
        Log::spy();

        $error = $this->errorOf(fn () => $this->publish());

        $this->assertInstanceOf($class, $error);
        $this->assertStringNotContainsString(self::TOKEN, (string) $error);
        Http::assertSentCount($requests);
        Log::shouldNotHaveReceived('error');
    }

    public static function errorAnswers(): array
    {
        return [
            [401, PortalTokenRefused::class, 1],
            [403, PortalInvalidAnswer::class, 1],
            [404, ProposalNotInPortal::class, 1],
            [409, ProposalDeletedInPortal::class, 1],
            [413, ProposalRefused::class, 1],
            [422, ProposalRefused::class, 1],
            [429, PortalUnavailable::class, 3],
            [500, PortalUnavailable::class, 3],
            [503, PortalUnavailable::class, 3],
        ];
    }

    public function test_422_names_the_wrong_fields(): void
    {
        Http::fake([self::API.'*' => Http::response(['errors' => ['pincode' => ["Pincode must be\u{0000} 6 digits."], 'email' => ['Wrong email.']]], 422)]);

        $error = $this->errorOf(fn () => $this->publish());

        $this->assertInstanceOf(ProposalRefused::class, $error);
        $this->assertSame(['pincode' => 'Pincode must be 6 digits.', 'email' => 'Wrong email.'], $error->errors);
    }

    public function test_it_waits_as_long_as_the_portal_asks_and_then_succeeds(): void
    {
        Http::fake([self::API.'*' => Http::sequence()
            ->push('', 429, ['Retry-After' => '7'])
            ->push('', 502)
            ->push($this->page([], '3-0'))]);

        $this->assertSame('3-0', app(PortalClient::class)->events(null)->nextAfter);
        Sleep::assertSequence([Sleep::for(7)->seconds(), Sleep::for(2)->seconds()]);
    }

    public function test_a_long_wait_is_left_to_the_queue(): void
    {
        Http::fake([self::API.'*' => Http::response('', 429, ['Retry-After' => '55'])]);

        $this->assertInstanceOf(PortalUnavailable::class, $this->errorOf(fn () => app(PortalClient::class)->events(null)));
        Http::assertSentCount(1);
        Sleep::assertNeverSlept();
    }

    public function test_a_timeout_is_tried_again_a_few_times(): void
    {
        $calls = 0;
        Http::fake(function () use (&$calls): void {
            $calls++;

            throw new ConnectionException('cURL error 28: timed out');
        });

        $this->assertInstanceOf(PortalUnavailable::class, $this->errorOf(fn () => $this->publish()));
        $this->assertSame(3, $calls);
    }

    #[DataProvider('brokenAnswers')]
    public function test_a_broken_answer_is_refused(mixed $body): void
    {
        Http::fake([self::API.'*' => Http::response($body)]);

        $this->assertInstanceOf(PortalInvalidAnswer::class, $this->errorOf(fn () => $this->publish()));
        $this->assertDatabaseMissing('intentscore_proposals', ['portal_id' => 37]);
    }

    public static function brokenAnswers(): array
    {
        $data = ['id' => 37, 'external_id' => 'proposal-7', 'reference' => 'TK-0035', 'url' => 'https://portal.test/35/a'];

        return [
            'web page' => ['<html>Welcome</html>'],
            'half an answer' => ['{"data": {"id": 37'],
            'empty' => [''],
            'no data' => [['ok' => true]],
            'other proposal' => [['data' => ['external_id' => 'proposal-8'] + $data]],
            'no link' => [['data' => ['url' => null] + $data]],
            'dangerous link' => [['data' => ['url' => 'javascript://portal.test/%0Aalert(1)'] + $data]],
            'no id' => [['data' => ['id' => '37'] + $data]],
        ];
    }

    private function errorOf(callable $work): ?PortalException
    {
        try {
            $work();
        } catch (PortalException $exception) {
            return $exception;
        }

        return null;
    }
}
