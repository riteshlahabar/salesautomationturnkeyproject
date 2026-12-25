<?php

namespace Modules\Dashboard\Repositories;

use DateTimeInterface;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Modules\IntentScore\Models\SentVersion;
use Modules\Proposal\Models\ProposalResult;
use stdClass;

/** Money of proposals. The value comes from the version that was sent, never from the solution as it is now. */
class SalesRepository
{
    /**
     * The first version that arrived at each client, when that was after the time. A business has one proposal,
     * so it counts once. The kind of solution is the line of the price list that the price rests on.
     *
     * @return Collection<int, stdClass> With sent_at, essentials_price_paise, business_type and solution
     */
    public function firstSendings(DateTimeInterface $from): Collection
    {
        return SentVersion::query()
            ->from('intentscore_sent_versions as sent')
            ->join('intentscore_proposals as portal', 'portal.id', '=', 'sent.sent_proposal_id')
            ->join('proposal_versions as offered', fn (JoinClause $join) => $join
                ->on('offered.proposal_id', '=', 'portal.proposal_id')
                ->on('offered.version', '=', 'sent.version'))
            ->join('proposals', 'proposals.id', '=', 'offered.proposal_id')
            ->join('businesses', 'businesses.id', '=', 'proposals.business_id')
            ->leftJoin('price_calculations as price', fn (JoinClause $join) => $join
                ->on('price.solution_id', '=', 'offered.solution_id')
                ->whereNotExists(fn (QueryBuilder $newer) => $newer
                    ->from('price_calculations as newer')
                    ->whereColumn('newer.solution_id', 'price.solution_id')
                    ->whereColumn('newer.id', '>', 'price.id')))
            ->leftJoin('minimum_prices', 'minimum_prices.id', '=', 'price.minimum_price_id')
            ->where('sent.sent_at', '>=', $from)
            ->whereNotExists(fn (QueryBuilder $earlier) => $earlier
                ->from('intentscore_sent_versions as earlier')
                ->whereColumn('earlier.sent_proposal_id', 'sent.sent_proposal_id')
                ->where(fn (QueryBuilder $time) => $time
                    ->whereColumn('earlier.sent_at', '<', 'sent.sent_at')
                    ->orWhere(fn (QueryBuilder $same) => $same
                        ->whereColumn('earlier.sent_at', 'sent.sent_at')
                        ->whereColumn('earlier.version', '<', 'sent.version'))))
            ->orderBy('sent.id')
            ->toBase()
            ->get(['sent.sent_at', 'offered.essentials_price_paise', 'businesses.business_type', 'minimum_prices.solution']);
    }

    /** @return Collection<int, ProposalResult> That became won or lost after the time */
    public function results(DateTimeInterface $from): Collection
    {
        return ProposalResult::query()
            ->where('decided_at', '>=', $from)
            ->orderBy('id')
            ->get(['id', 'outcome', 'deal_value_paise', 'advance_paise', 'lost_reason']);
    }
}
