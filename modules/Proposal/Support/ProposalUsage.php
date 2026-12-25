<?php

namespace Modules\Proposal\Support;

use Modules\Leads\Contracts\BusinessUsage;
use Modules\Proposal\Repositories\ProposalRepository;

class ProposalUsage implements BusinessUsage
{
    public function __construct(private readonly ProposalRepository $proposals) {}

    /** A business never has more than one. */
    public function usedIn(int $businessId): ?string
    {
        return $this->proposals->isUsed($businessId) ? '1 proposal' : null;
    }
}
