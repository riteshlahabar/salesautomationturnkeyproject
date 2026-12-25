<?php

namespace Modules\Solution\Repositories;

use Modules\Research\Models\ResearchDossier;
use Modules\Solution\Enums\SolutionStatus;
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

    public function countForBusiness(int $businessId): int
    {
        return Solution::query()->where('business_id', $businessId)->count();
    }
}
