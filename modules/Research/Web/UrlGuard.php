<?php

namespace Modules\Research\Web;

use Symfony\Component\HttpFoundation\IpUtils;

/** Lets only normal public web addresses through, so a website can never point us at our own network. */
class UrlGuard
{
    /** Public by number, but still not a normal website: multicast, tunnels to IPv4, cloud metadata. */
    private const BLOCKED_RANGES = [
        '224.0.0.0/4',
        '192.88.99.0/24',
        '168.63.129.16/32',
        '::/8',
        '64:ff9b::/16',
        '2001::/32',
        '2002::/16',
        'fec0::/10',
        'ff00::/8',
    ];

    public function __construct(private readonly HostResolver $resolver) {}

    /** @throws UnsafeUrl */
    public function check(string $url): SafeTarget
    {
        $parts = preg_match('/[\x00-\x20\x7F\\\\]/', $url) === 1 ? false : parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');

        if ($parts === false || ! in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeUrl('The website address is not a normal http or https address.');
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (! in_array($port, [80, 443], true)) {
            throw new UnsafeUrl('The website address uses a port that is not allowed.');
        }

        $host = $this->host($parts['host'] ?? '');
        $path = $this->encode($parts['path'] ?? '/');
        $query = isset($parts['query']) ? '?'.$this->encode($parts['query']) : '';

        $origin = "{$scheme}://{$host}".($port === ($scheme === 'https' ? 443 : 80) ? '' : ":{$port}");

        return new SafeTarget($origin, $origin.$path.$query, $host, $port, $this->publicIp($host));
    }

    private function encode(string $text): string
    {
        return preg_replace_callback('/[^\x21-\x7E]/', fn (array $byte): string => rawurlencode($byte[0]), $text);
    }

    /** Only real domain names: no IP address in any notation, no "localhost". */
    private function host(string $host): string
    {
        $host = rtrim(strtolower($host), '.');
        $ascii = $host === '' ? false : idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);

        if ($ascii === false || preg_match('/^(?:[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9_])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})$/', $ascii) !== 1) {
            throw new UnsafeUrl('The website address is not a public domain name.');
        }

        return $ascii;
    }

    private function publicIp(string $host): string
    {
        $addresses = $this->resolver->addresses($host);

        if ($addresses === []) {
            throw new UnsafeUrl('The website name was not found.');
        }

        foreach ($addresses as $address) {
            if (! $this->isPublic($address)) {
                throw new UnsafeUrl('The website points to an address that is not public.');
            }
        }

        return $addresses[0];
    }

    private function isPublic(string $address): bool
    {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false
            && ! IpUtils::checkIp($address, self::BLOCKED_RANGES);
    }
}
