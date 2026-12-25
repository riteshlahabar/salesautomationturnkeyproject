<?php

namespace Modules\Leads\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Leads\Models\Business;

class SetBusinessActive
{
    public function handle(Business $business, bool $isActive): void
    {
        DB::transaction(fn (): bool => $business->update(['is_active' => $isActive]));
    }
}
