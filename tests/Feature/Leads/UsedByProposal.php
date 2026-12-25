<?php

namespace Tests\Feature\Leads;

use Modules\Leads\Contracts\BusinessUsage;

class UsedByProposal implements BusinessUsage
{
    public function usedIn(int $businessId): string
    {
        return '2 proposals';
    }
}
