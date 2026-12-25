<?php

namespace Modules\IntentScore\Actions;

use Modules\IntentScore\Jobs\SendProposal;
use Modules\IntentScore\Models\SentProposal;

/** Puts the sending of one version in the queue. The reason of an older failure is taken away first. */
class RequestSending
{
    public function handle(int $proposalId, int $version): void
    {
        SentProposal::query()->where('proposal_id', $proposalId)->whereNotNull('failure_reason')->update(['failure_reason' => null]);
        SendProposal::dispatch($proposalId, $version)->afterCommit();
    }
}
