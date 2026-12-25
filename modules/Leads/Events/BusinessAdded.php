<?php

namespace Modules\Leads\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class BusinessAdded implements ShouldDispatchAfterCommit
{
    public function __construct(public int $businessId) {}
}
