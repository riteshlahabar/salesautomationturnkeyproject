<?php

namespace Modules\Leads\Support;

final class WebsiteAddress
{
    private const string HOST = '/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]+)$/';

    /**
     * Full http(s) address with a lower-case host, or null when it is not a website.
     */
    public static function normalise(string $value): ?string
    {
        $value = trim($value);

        if ($value === '' || preg_match('/[\s"<>\\\\]/u', $value) === 1) {
            return null;
        }

        $url = preg_match('/^[a-z][a-z0-9+.\-]*:\/\//i', $value) === 1 ? $value : 'https://'.$value;
        $parts = parse_url($url);

        if ($parts === false || isset($parts['user']) || ! isset($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $host = self::asciiHost($parts['host']);

        if ($host === null || ! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $path = $parts['path'] ?? '';

        return $scheme.'://'.$host
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .($path === '/' ? '' : $path)
            .(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    /**
     * The domain that identifies the business, or null for a missing or shared one.
     *
     * @param  list<string>  $sharedHosts
     */
    public static function ownDomain(?string $website, array $sharedHosts): ?string
    {
        $address = $website === null ? null : self::normalise($website);

        if ($address === null) {
            return null;
        }

        $domain = (string) preg_replace('/^www\./', '', (string) parse_url($address, PHP_URL_HOST));

        foreach ($sharedHosts as $shared) {
            if ($domain === $shared || str_ends_with($domain, '.'.$shared)) {
                return null;
            }
        }

        return $domain;
    }

    private static function asciiHost(string $host): ?string
    {
        $host = idn_to_ascii(rtrim(mb_strtolower($host), '.'));

        return $host !== false && preg_match(self::HOST, $host) === 1 ? $host : null;
    }
}
