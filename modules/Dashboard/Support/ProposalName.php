<?php

namespace Modules\Dashboard\Support;

use Modules\IntentScore\Models\SentProposal;

/** The portal's reference, for example "TK-0035". Before the first sending there is only our own number. */
final class ProposalName
{
    public static function of(SentProposal $proposal): string
    {
        return $proposal->reference ?? "proposal {$proposal->proposal_id}";
    }
}
