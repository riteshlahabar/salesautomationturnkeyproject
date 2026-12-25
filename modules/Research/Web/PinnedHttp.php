<?php

namespace Modules\Research\Web;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Gets one address without following redirects. It connects to the IP address that was checked
 * and does not look the name up again, so a changed DNS answer cannot lead it elsewhere.
 */
class PinnedHttp
{
    /** @throws PageNotRead */
    public function get(SafeTarget $target, CarbonImmutable $deadline): WebResponse
    {
        $secondsLeft = now()->diffInMilliseconds($deadline) / 1000;

        if ($secondsLeft <= 0) {
            throw new PageNotRead('Reading the website took too long.');
        }

        $limit = config('research.website.max_bytes');
        $ip = str_contains($target->ip, ':') ? "[{$target->ip}]" : $target->ip;

        try {
            $response = Http::withUserAgent(config('research.website.user_agent'))
                ->withHeaders(['Accept' => 'text/html,text/css,text/plain;q=0.8', 'Accept-Encoding' => 'identity'])
                ->connectTimeout(config('research.website.connect_timeout_seconds'))
                ->timeout(min($secondsLeft, config('research.website.timeout_seconds')))
                ->withOptions([
                    'allow_redirects' => false,
                    'decode_content' => false,
                    'proxy' => '',
                    'curl' => [CURLOPT_RESOLVE => ["{$target->host}:{$target->port}:{$ip}"]],
                    'progress' => fn (int|float $total, int|float $loaded): int => max($total, $loaded) > $limit ? 1 : 0,
                ])
                ->get($target->url);
        } catch (ConnectionException|RequestException) {
            throw new PageNotRead('The website did not answer in time, is not secure or sent too much data.');
        }

        return new WebResponse(
            $target->url,
            $response->status(),
            strtolower($response->header('Content-Type')),
            $response->header('Location') ?: null,
            $this->body($response->body(), strtolower($response->header('Content-Encoding')), $limit),
        );
    }

    /** Some servers send gzip although we ask for plain text; it is unpacked with the same size limit. */
    private function body(string $body, string $encoding, int $limit): string
    {
        $plain = match ($encoding) {
            '', 'identity' => $body,
            'gzip', 'x-gzip' => $body === '' ? '' : @gzdecode($body, $limit),
            default => false,
        };

        if ($plain === false || strlen($plain) > $limit) {
            throw new PageNotRead('The page is too large or packed in an unknown way.');
        }

        return $plain;
    }
}
