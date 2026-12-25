<?php

namespace Modules\Research\Repositories;

use Illuminate\Support\Collection;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\ResearchDossier;

class DossierRepository
{
    public function latestFor(int $businessId): ?ResearchDossier
    {
        return ResearchDossier::query()->where('business_id', $businessId)->orderByDesc('version')->first();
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
}
