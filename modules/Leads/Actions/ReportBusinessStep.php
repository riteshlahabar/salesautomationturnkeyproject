<?php

namespace Modules\Leads\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Leads\Models\Business;

/**
 * Other modules call this when a business reaches a step. A status only goes forward, so a late or
 * repeated report, or new research of a business that is further already, changes nothing.
 */
class ReportBusinessStep
{
    /**
     * @return bool true when the status has changed
     */
    public function handle(int $businessId, BusinessStatus $status): bool
    {
        return DB::transaction(function () use ($businessId, $status): bool {
            // Weaker than "for update": saving a record that points to the business does not have to wait.
            $business = Business::query()->lock('for no key update')->find($businessId);

            if ($business === null || ! $status->isAfter($business->status)) {
                return false;
            }

            return $business->forceFill(['status' => $status])->save();
        });
    }
}
