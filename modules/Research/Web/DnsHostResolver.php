<?php

namespace Modules\Research\Web;

class DnsHostResolver implements HostResolver
{
    public function addresses(string $host): array
    {
        return [
            ...(gethostbynamel($host) ?: []),
            ...array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'),
        ];
    }
}
