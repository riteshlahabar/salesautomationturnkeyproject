<?php

namespace Modules\Proposal\Listeners;

use Illuminate\Support\Facades\DB;
use Modules\Proposal\Actions\StartProposal;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Solution\Models\PriceCalculation;

/** The Solution module has no event for a new price, so this listens to its price history. The first price has no demo yet. */
class RenewProposalAfterPriceChange
{
    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly StartProposal $startProposal,
    ) {}

    public function handle(PriceCalculation $price): void
    {
        DB::afterCommit(function () use ($price): void {
            $businessId = $this->proposals->businessOfSolution($price->solution_id);

            if ($businessId !== null && $this->proposals->isUsed($businessId)) {
                $this->startProposal->handle($businessId);
            }
        });
    }
}
