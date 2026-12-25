<?php

namespace Modules\Leads\Services;

use Modules\Leads\Events\BusinessAdded;

/**
 * Tells other modules about new businesses. They are already saved, so a listener
 * that fails is reported and does not stop the rest.
 */
class BusinessAnnouncer
{
    public function added(int ...$businessIds): void
    {
        foreach ($businessIds as $businessId) {
            rescue(fn () => event(new BusinessAdded($businessId)));
        }
    }
}
