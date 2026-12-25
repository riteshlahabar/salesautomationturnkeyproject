<?php

namespace Modules\Research\Web;

/** A checked address together with the one IP address that may be used for it. */
final readonly class SafeTarget
{
    public function __construct(
        /** Scheme and host, with the port when it is not the usual one. */
        public string $origin,
        public string $url,
        public string $host,
        public int $port,
        public string $ip,
    ) {}
}
