<?php

namespace Modules\IntentScore\Services;

use Modules\IntentScore\Exceptions\PortalNotConfigured;

class PortalSettings
{
    private const array LOCAL_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    /** Nothing is filled in, so this installation does not use the portal. */
    public function isSwitchedOff(): bool
    {
        return blank(config('intentscore.url')) && blank(config('intentscore.token'));
    }

    /** Without a slash at the end. */
    public function url(): string
    {
        $url = rtrim(trim((string) config('intentscore.url')), '/');

        if ($url === '') {
            throw new PortalNotConfigured('INTENTSCORE_URL is missing in .env.');
        }

        $parts = parse_url($url);
        $hasExtras = array_intersect_key($parts ?: [], array_flip(['user', 'pass', 'query', 'fragment'])) !== [];

        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || $hasExtras) {
            throw new PortalNotConfigured('INTENTSCORE_URL in .env is not a correct address, for example https://portal.example.com.');
        }

        if (strtolower($parts['scheme']) !== 'https' && ! $this->isLocal($parts)) {
            throw new PortalNotConfigured('INTENTSCORE_URL in .env must start with https://, or the token could be read on the way.');
        }

        return $url;
    }

    public function token(): string
    {
        $token = trim((string) config('intentscore.token'));

        // A line break or a space inside would break the header it is sent in.
        return preg_match('/\A[\x21-\x7E]+\z/', $token) === 1
            ? $token
            : throw new PortalNotConfigured('INTENTSCORE_TOKEN is missing or wrong in .env.');
    }

    /** @param  array<string, string|int>  $parts */
    private function isLocal(array $parts): bool
    {
        return strtolower($parts['scheme']) === 'http' && in_array(strtolower($parts['host']), self::LOCAL_HOSTS, true);
    }
}
