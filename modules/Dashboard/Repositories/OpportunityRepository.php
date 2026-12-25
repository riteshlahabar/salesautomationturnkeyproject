<?php

namespace Modules\Dashboard\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Modules\IntentScore\Models\SentProposal;
use Modules\Leads\Models\Business;
use Modules\Research\Models\OpportunityScore;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Models\TechnologyOpportunity;
use Modules\Research\Repositories\DossierRepository;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\PriceCalculation;
use stdClass;

/** The newest research and the newest solution of each business, as they are now. */
class OpportunityRepository
{
    public function __construct(
        private readonly DossierRepository $dossiers,
        private readonly WorkRepository $work,
    ) {}

    /** @return Collection<int, string|null> The type of every business */
    public function businessTypes(): Collection
    {
        return Business::query()->orderBy('id')->toBase()->pluck('business_type');
    }

    /** @return Collection<int, string> One score category for each business that has a score */
    public function scoreCategories(): Collection
    {
        return OpportunityScore::query()->whereIn('dossier_id', $this->dossiers->newest()->select('id'))->toBase()->pluck('category');
    }

    /** @return Collection<int, string> Each kind of opportunity once for each business */
    public function opportunityKinds(): Collection
    {
        return TechnologyOpportunity::query()
            ->whereIn('dossier_id', $this->dossiers->newest()->select('id'))
            ->distinct()
            ->toBase()
            ->get(['dossier_id', 'category'])
            ->pluck('category');
    }

    /** @return Collection<int, stdClass> With price_paise and solution, the line of the price list; one for each business */
    public function solutionPrices(): Collection
    {
        return PriceCalculation::query()
            ->join('minimum_prices', 'minimum_prices.id', '=', 'price_calculations.minimum_price_id')
            ->whereIn('solution_id', $this->work->newestSolutions()->where('status', SolutionStatus::Ready)->select('id'))
            ->whereNotExists(fn (QueryBuilder $newer) => $newer
                ->from('price_calculations as newer')
                ->whereColumn('newer.solution_id', 'price_calculations.solution_id')
                ->whereColumn('newer.id', '>', 'price_calculations.id'))
            ->orderBy('price_calculations.id')
            ->toBase()
            ->get(['price_calculations.price_paise', 'minimum_prices.solution']);
    }

    /** @return Collection<int, ResearchDossier> Qualified, with business and score; best score first */
    public function best(int $limit, bool $withoutSent): Collection
    {
        $query = $this->dossiers->newest()
            ->with(['business:id,business_name', 'score:id,dossier_id,total,category'])
            ->whereRelation('business', 'is_active', true)
            ->whereRelation('score', 'is_qualified', true)
            ->when($withoutSent, fn (Builder $query) => $query->whereNotIn('business_id', SentProposal::query()
                ->join('proposals', 'proposals.id', '=', 'intentscore_proposals.proposal_id')
                ->whereHas('versions')
                ->select('proposals.business_id')));
        $this->dossiers->sortByScore($query, 'desc');

        return $query->orderBy('id')->limit($limit)->get();
    }
}
