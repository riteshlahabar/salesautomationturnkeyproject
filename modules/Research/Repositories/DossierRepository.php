<?php

namespace Modules\Research\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Models\OpportunityScore;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\ResearchDossier;

class DossierRepository
{
    public function latestFor(int $businessId): ?ResearchDossier
    {
        return ResearchDossier::query()->where('business_id', $businessId)->orderByDesc('version')->first();
    }

    /** A newer research that has not read the website yet says nothing about it. */
    public function newestWithWebsiteRead(int $businessId): ?ResearchDossier
    {
        return ResearchDossier::query()->where('business_id', $businessId)->whereNotNull('website_read_at')->orderByDesc('version')->first();
    }

    /** The newest version with everything a person reads; the text of the pages is left out. */
    public function reportFor(int $businessId): ?ResearchDossier
    {
        return $this->latestFor($businessId)?->load([
            'sources' => fn (HasMany $sources) => $sources->select(['id', 'dossier_id', 'url', 'title', 'fetched_at'])->orderBy('id'),
            'claims' => fn (HasMany $claims) => $claims->orderBy('id'),
            'opportunities' => fn (HasMany $opportunities) => $opportunities->orderBy('id'),
            'score',
        ]);
    }

    /**
     * Only the newest version of each business.
     *
     * @return Builder<ResearchDossier>
     */
    public function newest(): Builder
    {
        return ResearchDossier::query()->whereNotExists(fn (QueryBuilder $newer) => $newer
            ->from('research_dossiers as newer')
            ->whereColumn('newer.business_id', 'research_dossiers.business_id')
            ->whereColumn('newer.version', '>', 'research_dossiers.version'));
    }

    /**
     * Businesses without a score always come last.
     *
     * @param  Builder<ResearchDossier>  $query
     */
    public function sortByScore(Builder $query, string $direction): void
    {
        $query->withExists('score')->orderByDesc('score_exists')->orderBy(
            OpportunityScore::query()->select('total')->whereColumn('dossier_id', 'research_dossiers.id'),
            $direction,
        );
    }

    public function createVersion(int $businessId, int $version): ResearchDossier
    {
        return ResearchDossier::create([
            'business_id' => $businessId,
            'version' => $version,
            'status' => DossierStatus::Running,
            'limitations' => [],
        ]);
    }

    /** @return Collection<int, ResearchClaim> By claim id */
    public function claims(ResearchDossier $dossier): Collection
    {
        return $dossier->claims()->orderBy('id')->get()->keyBy('id');
    }

    /** @param  list<string>  $limitations */
    public function addLimitations(ResearchDossier $dossier, array $limitations): void
    {
        $dossier->limitations = array_values(array_unique([...$dossier->limitations, ...$limitations]));
        $dossier->save();
    }

    /** @return list<int> Ids of businesses with a finished research that had this result, in any version */
    public function researchedBusinesses(bool $isQualified): array
    {
        return ResearchDossier::query()
            ->whereNotNull('completed_at')
            ->whereRelation('score', 'is_qualified', $isQualified)
            ->distinct()
            ->pluck('business_id')
            ->all();
    }
}
