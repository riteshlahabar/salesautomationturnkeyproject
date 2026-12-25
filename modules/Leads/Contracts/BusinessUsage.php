<?php

namespace Modules\Leads\Contracts;

/**
 * Lets another module stop a business from being deleted. Register in its ServiceProvider:
 * $this->app->tag([ProposalUsage::class], BusinessUsage::class);
 */
interface BusinessUsage
{
    /**
     * Where the business is used, such as "2 proposals", or null when it is not.
     */
    public function usedIn(int $businessId): ?string;
}
