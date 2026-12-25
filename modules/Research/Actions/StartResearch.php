<?php

namespace Modules\Research\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Jobs\ResearchBusiness;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Repositories\DossierRepository;

/** Puts the research of a business in the queue. Calling it twice never makes a second dossier. */
class StartResearch
{
    public function __construct(private readonly DossierRepository $dossiers) {}

    /**
     * An unfinished or failed dossier goes on where it stopped.
     *
     * @param  bool  $newVersion  Research a business again although its last dossier is finished
     * @return ResearchDossier|null Null when the business no longer exists
     */
    public function handle(int $businessId, bool $newVersion = false): ?ResearchDossier
    {
        return DB::transaction(function () use ($businessId, $newVersion): ?ResearchDossier {
            // The lock makes a second call for the same business wait until this one is saved.
            if (Business::query()->lockForUpdate()->find($businessId) === null) {
                return null;
            }

            $latest = $this->dossiers->latestFor($businessId);
            $isFinished = $latest?->completed_at !== null;

            if ($isFinished && ! $newVersion) {
                return $latest;
            }

            $dossier = $latest === null || $isFinished
                ? $this->dossiers->createVersion($businessId, ($latest->version ?? 0) + 1)
                : $latest;
            $dossier->update(['status' => DossierStatus::Running, 'failure_reason' => null]);
            ResearchBusiness::dispatch($dossier->id)->afterCommit();

            return $dossier;
        });
    }
}
