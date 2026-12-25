<?php

namespace Modules\IntentScore\Contracts;

use Modules\IntentScore\Data\ProposalToPublish;

/** Implemented by the Proposal module, so the queue holds only ids and no page or contact details. */
interface ProposalSource
{
    public function toPublish(int $proposalId, int $version): ProposalToPublish;
}
