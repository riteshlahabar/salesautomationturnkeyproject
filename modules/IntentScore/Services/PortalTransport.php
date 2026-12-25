<?php

namespace Modules\IntentScore\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\IntentScore\Exceptions\PortalException;
use Modules\IntentScore\Exceptions\PortalInvalidAnswer;
use Modules\IntentScore\Exceptions\PortalNotConfigured;
use Modules\IntentScore\Exceptions\PortalTokenRefused;
use Modules\IntentScore\Exceptions\PortalUnavailable;
use Modules\IntentScore\Exceptions\ProposalDeletedInPortal;
use Modules\IntentScore\Exceptions\ProposalNotInPortal;
use Modules\IntentScore\Exceptions\ProposalRefused;

/**
 * Sends one request to the portal, a few times when needed, and turns every problem into a
 * PortalException. Redirects are not followed, so the token goes to the configured address only.
 */
class PortalTransport
{
    public function __construct(
        private readonly PortalSettings $settings,
        private readonly VisitorText $text,
    ) {}

    /**
     * @param  array<string, string>  $query
     * @return array<mixed>
     *
     * @throws PortalException
     */
    public function get(string $path, array $query = []): array
    {
        return $this->send(fn (PendingRequest $http, string $url): Response => $http->get($url.$path, $query));
    }

    /**
     * @return array<mixed>
     *
     * @throws PortalException
     */
    public function post(string $path, string $json): array
    {
        return $this->send(fn (PendingRequest $http, string $url): Response => $http->withBody($json, 'application/json')->post($url.$path));
    }

    /** @param  callable(PendingRequest, string): Response  $request */
    private function send(callable $request): array
    {
        $url = $this->settings->url().'/api/v1/';
        $token = $this->settings->token();

        for ($retries = 0; ; $retries++) {
            $response = null;

            try {
                $response = $request($this->http()->withToken($token), $url);
            } catch (ConnectionException) {
                // Handled below. The original error is not passed on: it holds the whole request.
            } catch (RequestException $exception) {
                // An error answer that broke off half way is handled like a complete one.
                $response = $exception->response;
            }

            if ($response?->successful()) {
                $answer = $response->json();

                return is_array($answer) ? $answer : throw new PortalInvalidAnswer('The IntentScore portal sent an answer that cannot be read.');
            }

            if (! $this->canRetry($response, $retries)) {
                throw $this->reason($response);
            }

            $this->wait($retries, $response);
        }
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()
            ->withoutRedirecting()
            ->connectTimeout(config('intentscore.connect_timeout_seconds'))
            ->timeout(config('intentscore.timeout_seconds'));
    }

    private function canRetry(?Response $response, int $retries): bool
    {
        return $retries < config('intentscore.retries')
            && ($response === null || $response->tooManyRequests() || $response->serverError())
            && $this->askedSeconds($response) <= config('intentscore.longest_retry_wait_seconds');
    }

    /** Waits as long as the portal asks, otherwise 1, 2, 4... seconds. */
    private function wait(int $retries, ?Response $response): void
    {
        Sleep::for($this->askedSeconds($response) ?: 2 ** $retries)->seconds();
    }

    private function askedSeconds(?Response $response): int
    {
        return max(0, (int) $response?->header('Retry-After'));
    }

    private function reason(?Response $response): PortalException
    {
        $status = $response?->status();

        return match (true) {
            $status === null => new PortalUnavailable('The IntentScore portal did not answer. Try again later.'),
            $status === 401 => new PortalTokenRefused('The IntentScore portal did not accept the token. Check INTENTSCORE_TOKEN in .env.'),
            $status === 404 => new ProposalNotInPortal('The IntentScore portal does not know this proposal. If this happens every time, check INTENTSCORE_URL in .env.'),
            $status === 409 => new ProposalDeletedInPortal('This proposal was deleted in the IntentScore portal, so it cannot be sent again. Make a new proposal.'),
            $status === 413 => new ProposalRefused(['html_page' => 'The page is too large for the portal.']),
            $status === 422 => new ProposalRefused($this->fieldErrors($response)),
            $status === 429 => new PortalUnavailable('The IntentScore portal got too many requests. Try again in a minute.'),
            $status >= 500 => new PortalUnavailable("The IntentScore portal has a problem now (HTTP {$status}). Try again later."),
            $status >= 300 && $status < 400 => new PortalNotConfigured('The IntentScore portal has moved to another address. Set the final address in INTENTSCORE_URL.'),
            default => new PortalInvalidAnswer("The IntentScore portal did not accept the request (HTTP {$status})."),
        };
    }

    /** @return array<string, string> The first message per field */
    private function fieldErrors(Response $response): array
    {
        $errors = [];

        foreach (array_slice((array) $response->json('errors'), 0, 30, true) as $field => $messages) {
            $message = is_array($messages) ? reset($messages) : $messages;

            if (is_string($message)) {
                $errors[(string) $field] = $this->text->clean($message, 200) ?? '';
            }
        }

        return array_filter($errors) ?: ['proposal' => 'The portal did not say which field is wrong.'];
    }
}
