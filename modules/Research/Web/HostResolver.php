<?php

namespace Modules\Research\Web;

interface HostResolver
{
    /** @return list<string> All IP addresses of the host, IPv4 first */
    public function addresses(string $host): array;
}
