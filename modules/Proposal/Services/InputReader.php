<?php

namespace Modules\Proposal\Services;

use Modules\Demo\Repositories\DemoRepository;
use Modules\Leads\Models\Business;
use Modules\Proposal\Data\Offer;
use Modules\Proposal\Data\ProposalInput;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Solution\Services\ClientView;

/** What a new version would be made from right now. */
class InputReader
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly ClientView $solutions,
        private readonly DemoRepository $demos,
        private readonly BusinessDetails $details,
    ) {}

    /** Null while the newest priced solution has no demo that may be sent. */
    public function read(Business $business): ?ProposalInput
    {
        $solutionId = $this->proposals->newestPricedSolutionId($business->id);
        $demo = $solutionId === null ? null : $this->demos->latestPublishable($solutionId);

        return $demo === null
            ? null
            : new ProposalInput(Offer::of($this->solutions->forSolution($solutionId)), $demo->id, $this->details->of($business));
    }
}
