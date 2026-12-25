<?php

namespace Modules\Proposal\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Proposal\Enums\ProposalState;
use Modules\Proposal\Models\ProposalVersion;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Proposal\Services\ProposalStates;
use Modules\Shared\Exceptions\ActionRefused;

/** Another try after the sending of an approved version failed. */
class SendAgain
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly ProposalStates $states,
        private readonly SendVersion $send,
    ) {}

    /** @throws ActionRefused */
    public function handle(int $versionId): ProposalVersion
    {
        return DB::transaction(function () use ($versionId): ProposalVersion {
            $version = $this->proposals->lockNewest($versionId);

            if ($this->states->of($version) !== ProposalState::SendingFailed) {
                throw new ActionRefused('Only an approved version whose sending failed can be sent again.');
            }

            $this->send->handle($version);

            return $version;
        });
    }
}
