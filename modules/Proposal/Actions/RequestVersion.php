<?php

namespace Modules\Proposal\Actions;

use Modules\Proposal\Models\ProposalVersion;
use Modules\Shared\Exceptions\ActionRefused;

/** A person asks for a version from the newest solution and demo, or for another try after a failure. */
class RequestVersion
{
    public function __construct(private readonly StartProposal $startProposal) {}

    /** @throws ActionRefused */
    public function handle(ProposalVersion $seen): ProposalVersion
    {
        return $this->startProposal->handle($seen->proposal->business_id, retryFailed: true)
            ?? throw new ActionRefused('The newest solution has no demo yet that can be sent.');
    }
}
