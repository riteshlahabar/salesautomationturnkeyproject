<?php

namespace Modules\Leads\Actions;

use Modules\Leads\Models\Business;

class SetBusinessActive
{
    public function handle(Business $business, bool $isActive): void
    {
        $business->update(['is_active' => $isActive]);
    }
}
