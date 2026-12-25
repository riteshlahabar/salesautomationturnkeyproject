<?php

namespace Modules\Ai\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\Ai\Data\ClaudeReply;
use Modules\Ai\Exceptions\AiInvalidAnswer;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Exceptions\AiRejected;
use Modules\Ai\Exceptions\AiUnavailable;
use Modules\Ai\Exceptions\CallFailed;
use SensitiveParameter;

/** Sends one request to Claude and repeats it only when Claude did not charge for the failed try. */
class ClaudeTransport
{
    /** cURL errors where the request never reached Claude: name not found, connection refused. */
    private const NOT_SENT = [6, 7];

    /**
     * @param  array<string, mixed>  $body
     *
     * @throws CallFailed
     */
    public function send(array $body, #[SensitiveParameter] string $apiKey): ClaudeReply
    {
        for ($retries = 0; ; $retries++) {
            try {
                $response = Http::withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => config('ai.version'),
                ])
                    ->withoutRedirecting()
                    ->connectTimeout(config('ai.connect_timeout_seconds'))
                    ->timeout(config('ai.timeout_seconds'))
                    ->post(config('ai.url'), $body);
            } catch (ConnectionException $exception) {
                $this->stopUnlessNotSent($exception, $retries);
                $this->wait($retries, null);

                continue;
            } catch (RequestException $exception) {
                // An error answer that broke off half way is handled like a complete one.
                $response = $exception->response;
            }

            if ($response->successful()) {
                return $this->reply($response, $retries);
            }

            if (! $this->canRetry($response, $retries)) {
                throw new CallFailed($this->reason($response), $retries);
            }

            $this->wait($retries, $response->header('retry-after'));
        }
    }

    private function stopUnlessNotSent(ConnectionException $exception, int $retries): void
    {
        preg_match('/cURL error (\d+)/', $exception->getMessage(), $match);
        $notSent = in_array((int) ($match[1] ?? 0), self::NOT_SENT, true);

        if (! $notSent) {
            throw new CallFailed(new AiUnavailable('Claude did not answer in time.'), $retries, mayBeCharged: true);
        }

        if ($retries >= config('ai.retries')) {
            throw new CallFailed(new AiUnavailable('Claude cannot be reached.'), $retries);
        }
    }

    private function canRetry(Response $response, int $retries): bool
    {
        if ($retries >= config('ai.retries') || $this->isAccountLimit($response)) {
            return false;
        }

        if ((int) $response->header('retry-after') > config('ai.longest_retry_wait_seconds')) {
            return false;
        }

        return match ($response->header('x-should-retry')) {
            'true' => true,
            'false' => false,
            default => $this->isTemporary($response),
        };
    }

    private function isTemporary(Response $response): bool
    {
        return in_array($response->status(), [408, 409, 429], true) || $response->serverError();
    }

    private function isAccountLimit(Response $response): bool
    {
        return $response->json('error.details.error_code') === 'enforced_spend_limit_reached';
    }

    private function reason(Response $response): AiLimitReached|AiUnavailable|AiRejected
    {
        $type = $response->json('error.type');
        $detail = 'HTTP '.$response->status().(is_string($type) ? " {$type}" : '');

        return match (true) {
            $this->isAccountLimit($response) => new AiLimitReached("The spend limit of the Claude account is reached ({$detail})."),
            $this->isTemporary($response) => new AiUnavailable("Claude is not available now ({$detail})."),
            default => new AiRejected("Claude did not accept the request ({$detail})."),
        };
    }

    private function reply(Response $response, int $retries): ClaudeReply
    {
        $stopReason = $response->json('stop_reason');

        if (! is_string($stopReason)) {
            throw new CallFailed(new AiInvalidAnswer('Claude sent an answer that cannot be read.'), $retries, mayBeCharged: true);
        }

        $text = collect($response->json('content'))->where('type', 'text')->last();

        return new ClaudeReply(
            $stopReason,
            (string) ($text['text'] ?? ''),
            $response->json('usage.input_tokens'),
            $response->json('usage.output_tokens'),
            $response->json('stop_details.category'),
            $retries,
        );
    }

    /** Waits as long as Claude asks, otherwise 1, 2, 4... seconds plus a little chance. */
    private function wait(int $retries, ?string $retryAfter): void
    {
        $asked = (int) $retryAfter;

        Sleep::for($asked > 0 ? $asked * 1000 : (2 ** $retries) * 1000 + random_int(0, 500))->milliseconds();
    }
}
