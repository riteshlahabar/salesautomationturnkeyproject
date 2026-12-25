<?php

namespace Modules\IntentScore\Contracts;

/** Implemented by the Proposal module: this module knows a proposal only by its id. */
interface ProposalBusinesses
{
    /**
     * @param  list<int>  $proposalIds
     * @return array<int, int> Proposal id => business id
     */
    public function businessIds(array $proposalIds): array;
}
