<?php

namespace Modules\IntentScore\Services;

use Carbon\CarbonImmutable;
use DateTimeImmutable;

/** The portal writes Indian time with its offset; here times are kept in UTC. */
class PortalTime
{
    public function read(mixed $time): ?CarbonImmutable
    {
        $read = is_string($time) ? DateTimeImmutable::createFromFormat(DATE_ATOM, $time) : false;

        return $read === false ? null : CarbonImmutable::instance($read)->utc();
    }
}
