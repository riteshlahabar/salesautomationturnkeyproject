<?php

namespace Modules\Solution\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Research\Models\ResearchDossier;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\PriceCalculation;
use Modules\Solution\Models\Solution;

class SolutionRepository
{
    /** The newest finished research of a business, when its score is good enough for a proposal. */
    public function qualifiedDossier(int $businessId): ?ResearchDossier
    {
        $dossier = ResearchDossier::query()->with('score')
            ->where('business_id', $businessId)
            ->whereNotNull('completed_at')
            ->orderByDesc('version')
            ->first();

        return $dossier?->score?->is_qualified ? $dossier : null;
    }

    public function forDossier(int $dossierId): ?Solution
    {
        return Solution::query()->where('dossier_id', $dossierId)->first();
    }

    public function createVersion(ResearchDossier $dossier): Solution
    {
        $lastVersion = (int) Solution::query()->where('business_id', $dossier->business_id)->max('version');

        return Solution::query()->create([
            'business_id' => $dossier->business_id,
            'dossier_id' => $dossier->id,
            'version' => $lastVersion + 1,
            'status' => SolutionStatus::Designing,
        ]);
    }

    /** Call it inside a transaction. */
    public function lock(int $solutionId): Solution
    {
        return Solution::query()->lockForUpdate()->findOrFail($solutionId);
    }

    public function latestFor(int $businessId): ?Solution
    {
        return Solution::query()->where('business_id', $businessId)->orderByDesc('version')->first();
    }

    /** With the catalogue items and the research that it rests on. */
    public function withDesign(int $solutionId): Solution
    {
        return Solution::query()
            ->with(['business', 'modules.service', 'modules.component', 'dossier.opportunities', 'dossier.claims.source:id,url'])
            ->findOrFail($solutionId);
    }

    /** @return Collection<int, PriceCalculation> Newest first */
    public function priceHistory(Solution $solution): Collection
    {
        return $solution->calculations()->with(['user', 'minimumPrice'])->reorder('id', 'desc')->get();
    }

    /**
     * Solutions without a price always come last.
     *
     * @param  Builder<Solution>  $query
     */
    public function sortByPrice(Builder $query, string $direction): void
    {
        $query->withExists('calculations')->orderByDesc('calculations_exists')->orderBy(
            PriceCalculation::query()->select('price_paise')->whereColumn('solution_id', 'solutions.id')->orderByDesc('id')->limit(1),
            $direction,
        );
    }

    public function countForBusiness(int $businessId): int
    {
        return Solution::query()->where('business_id', $businessId)->count();
    }

    /** @return list<int> Business ids */
    public function businessesWithReadyOne(): array
    {
        return Solution::query()->where('status', SolutionStatus::Ready)->distinct()->pluck('business_id')->all();
    }
}
