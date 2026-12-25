<?php

namespace Tests\Feature\Audit;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Modules\Access\Filament\Pages\Login;
use Modules\Access\Filament\Resources\Users\Pages\EditUser;
use Modules\Access\Models\User;
use Modules\Ai\Contracts\AiClient;
use Modules\Ai\Data\AiRequest;
use Modules\Ai\Exceptions\AiException;
use Modules\Audit\Support\AuditValues;
use Modules\IntentScore\Exceptions\PortalException;
use Modules\IntentScore\Services\PortalClient;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PanelTestCase;
use Throwable;

/** GOV-018: nothing secret is ever written down. */
class SecretsTest extends PanelTestCase
{
    private const string AI_KEY = 'sk-ant-VerySecretKey-1';

    private const string TOKEN = 'VerySecretPortalToken-1';

    private const string PASSWORD = 'VerySecretPass-1';

    private string $logFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logFile = storage_path('logs/secrets-test-'.getmypid().'.log');
        config([
            'logging.default' => 'single',
            'logging.channels.single.path' => $this->logFile,
            'ai.api_key' => self::AI_KEY,
            'ai.monthly_limit_usd_cents' => '1000',
            'intentscore.url' => 'https://portal.test',
            'intentscore.token' => self::TOKEN,
        ]);
        Log::forgetChannel('single');
        Http::preventStrayRequests();
        Sleep::fake();
    }

    protected function tearDown(): void
    {
        Log::forgetChannel('single');
        @unlink($this->logFile);

        parent::tearDown();
    }

    /** @param  callable(): mixed  $answer */
    #[DataProvider('failures')]
    public function test_a_failed_call_never_shows_the_key_or_the_token(callable $answer): void
    {
        Http::fake(['*' => $answer]);

        $this->logErrorOf(fn () => $this->askClaude());
        $this->logErrorOf(fn () => $this->app->make(PortalClient::class)->engagement('proposal-7'));

        $this->assertInstanceOf(AiException::class, $this->errors[0]);
        $this->assertInstanceOf(PortalException::class, $this->errors[1]);
        $this->assertDatabaseCount('ai_usages', 1);
        $this->assertNothingLeaked();
    }

    /** @return array<string, array{callable(): mixed}> */
    public static function failures(): array
    {
        // An answer that repeats the secrets, as a proxy or a debug page can do.
        $echo = ['error' => ['type' => 'error', 'message' => self::AI_KEY.' '.self::TOKEN], 'message' => self::TOKEN];

        return [
            'refused' => [fn () => Http::response($echo, 401)],
            'server error' => [fn () => Http::response($echo, 500)],
            'other address' => [fn () => Http::response($echo, 302, ['Location' => 'https://evil.test/?'.self::TOKEN])],
            'broken answer' => [fn () => Http::response($echo)],
            'no connection' => [fn () => throw new ConnectionException('cURL error 28: x-api-key: '.self::AI_KEY.' Authorization: Bearer '.self::TOKEN)],
        ];
    }

    public function test_a_key_or_token_that_cannot_be_sent_is_not_repeated_in_the_error(): void
    {
        config(['ai.api_key' => self::AI_KEY."\nx", 'intentscore.token' => self::TOKEN."\nx"]);
        Http::fake();

        $this->logErrorOf(fn () => $this->askClaude());
        $this->logErrorOf(fn () => $this->app->make(PortalClient::class)->engagement('proposal-7'));

        $this->assertStringContainsString('ANTHROPIC_API_KEY', $this->errors[0]->getMessage());
        $this->assertNothingLeaked();
    }

    public function test_passwords_and_remember_tokens_stay_out_of_the_audit_log_and_the_log_file(): void
    {
        $administrator = User::factory()->superAdministrator()->create(['email' => 'owner@example.com']);
        Livewire::test(Login::class)->fillForm(['email' => 'owner@example.com', 'password' => self::PASSWORD])->call('authenticate');
        // The password typed in the wrong field.
        Livewire::test(Login::class)->fillForm(['email' => self::PASSWORD, 'password' => 'x'])->call('authenticate');
        $this->signIn($administrator);
        $user = User::factory()->create();
        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['password' => self::PASSWORD])->call('save')->assertHasNoFormErrors();
        $user->refresh()->setRememberToken('VerySecretRemember-1');
        $user->save();

        // A database error holds the values of its query: here a hash and a remember token.
        $this->logErrorOf(fn () => DB::transaction(fn () => $user->forceFill(['email' => 'owner@example.com', 'remember_token' => 'VerySecretRemember-2', 'password' => self::PASSWORD.'x'])->save()));

        $this->assertStringContainsString('update "users"', file_get_contents($this->logFile));
        $this->assertNothingLeaked($user->password, $user->fresh()->password);
    }

    public function test_secrets_deep_inside_a_value_are_hidden_too(): void
    {
        $this->assertSame(
            ['settings' => ['api_key' => AuditValues::HIDDEN, 'names' => ['a', 'b']]],
            AuditValues::clean(['settings' => ['api_key' => self::AI_KEY, 'names' => ['a', 'b']]]),
        );
    }

    /** @var list<Throwable> */
    private array $errors = [];

    private function logErrorOf(callable $work): void
    {
        try {
            $work();
            $this->fail('There was no error.');
        } catch (AssertionFailedError $failure) {
            throw $failure;
        } catch (Throwable $error) {
            $this->errors[] = $error;
            report($error);
        }
    }

    private function askClaude(): mixed
    {
        return $this->app->make(AiClient::class)->structured(new AiRequest('score', 'v1', 'system', 'input', ['type' => 'object', 'properties' => [], 'required' => [], 'additionalProperties' => false]));
    }

    private function assertNothingLeaked(string ...$more): void
    {
        $written = file_get_contents($this->logFile);
        $this->assertNotEmpty($written);

        foreach (['audit_logs', 'ai_usages'] as $table) {
            $written .= DB::table($table)->get()->toJson(JSON_UNESCAPED_SLASHES);
        }

        // A stack trace shows the first 15 letters of a text, so a part of a secret counts too.
        foreach (['VerySecret', '$2y$', ...$more] as $secret) {
            $this->assertStringNotContainsString($secret, $written);
        }
    }
}
