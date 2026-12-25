<?php

namespace Modules\Proposal\Services;

use Illuminate\Support\Collection;
use Modules\Proposal\Repositories\ProposalRepository;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Enums\Topic;
use Modules\Research\Models\ResearchClaim;
use Modules\Solution\Services\ClientText;

/** The research that a proposal may rest on. Guesses, conflicts and our own sales notes stay inside. */
class ClientClaims
{
    /** What we think of their money, their market and the person who decides is not for the client. */
    private const array INTERNAL_TOPICS = [Topic::DecisionMaker, Topic::RevenueModel, Topic::MarketPosition, Topic::Competitor];

    public function __construct(
        private readonly ProposalRepository $proposals,
        private readonly ClientText $text,
    ) {}

    /** @return Collection<int, ResearchClaim> By claim id */
    public function forSolution(int $solutionId): Collection
    {
        return $this->proposals->claims($solutionId)->filter(fn (ResearchClaim $claim): bool => $claim->kind !== ClaimKind::Assumption
            && ! $claim->is_conflicting
            && ! in_array($claim->topic, self::INTERNAL_TOPICS, true)
            && $this->text->clean($claim->statement) !== '');
    }
}
