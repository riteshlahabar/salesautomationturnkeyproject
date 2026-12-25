<?php

namespace Modules\Leads\Observers;

use Modules\Leads\Matching\MatchKeys;
use Modules\Leads\Models\Business;

/**
 * Keeps the match columns right whenever one business is saved.
 */
class BusinessObserver
{
    public function __construct(private readonly MatchKeys $keys) {}

    public function saving(Business $business): void
    {
        if ($business->isDirty(['business_name', 'city_village', 'website'])) {
            $business->forceFill($this->keys->for(
                (string) $business->business_name,
                (string) $business->city_village,
                $business->website,
            ));
        }
    }
}
