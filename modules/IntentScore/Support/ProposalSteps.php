<?php

namespace Modules\IntentScore\Support;

use Modules\IntentScore\Contracts\ProposalBusinesses;
use Modules\IntentScore\Repositories\SentProposalRepository;
use Modules\Leads\Contracts\BusinessStepSource;
use Modules\Leads\Enums\BusinessStatus;

class ProposalSteps implements BusinessStepSource
{
    /** @param  ProposalBusinesses|null  $businesses  Null until the Proposal module binds it */
    public function __construct(
        private readonly SentProposalRepository $proposals,
        private readonly ?ProposalBusinesses $businesses = null,
    ) {}

    public function businessesAt(BusinessStatus $status): array
    {
        return array_values($this->businesses?->businessIds($this->proposals->proposalIdsAt($status)) ?? []);
    }
}
