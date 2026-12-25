<?php

namespace Modules\Proposal\Listeners;

use Modules\Demo\Events\DemoReady;
use Modules\Proposal\Actions\StartProposal;
use Modules\Proposal\Repositories\ProposalRepository;

class StartProposalOfReadyDemo
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly StartProposal $startProposal,
    ) {}

    public function handle(DemoReady $event): void
    {
        $businessId = $this->proposals->businessOfSolution($event->solutionId);

        if ($businessId !== null) {
            $this->startProposal->handle($businessId);
        }
    }
}
