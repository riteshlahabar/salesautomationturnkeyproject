<?php

namespace Modules\Leads\Events;

/** Fired after commit, once for each new business. Research starts from it. */
final readonly class BusinessAdded
{
    public function __construct(public int $businessId) {}
}
