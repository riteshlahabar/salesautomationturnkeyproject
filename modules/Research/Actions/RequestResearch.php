<?php

namespace Modules\Research\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Leads\Models\Business;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Repositories\DossierRepository;
use Modules\Shared\Exceptions\ActionRefused;

/** A person asks for research. An old page or a double click never pays for something nobody asked for. */
class RequestResearch
{
    public function __construct(
        private readonly DossierRepository $dossiers,
        private readonly StartResearch $startResearch,
        private readonly AuditRecorder $audit,
    ) {}

    /**
     * @param  bool  $newVersion  True: research again. False: start the first research, or continue a failed one
     *
     * @throws ActionRefused
     */
    public function handle(int $businessId, bool $newVersion): ResearchDossier
    {
        return DB::transaction(function () use ($businessId, $newVersion): ResearchDossier {
            $business = Business::query()->lockForUpdate()->find($businessId)
                ?? throw new ActionRefused('This business does not exist any more.');

            $this->refuseWhenNotPossible($this->dossiers->latestFor($businessId), $newVersion);

            $dossier = $this->startResearch->handle($businessId, $newVersion);
            $this->audit->change(AuditAction::ResearchStarted, $business, new: ['version' => $dossier->version]);

            return $dossier;
        });
    }

    private function refuseWhenNotPossible(?ResearchDossier $latest, bool $newVersion): void
    {
        $isFinished = $latest?->completed_at !== null;

        $reason = match (true) {
            $latest?->status === DossierStatus::Running => 'The research is already running.',
            $newVersion && ! $isFinished => 'The last research is not finished. Continue it instead.',
            ! $newVersion && $isFinished => 'The research is already finished.',
            default => null,
        };

        if ($reason !== null) {
            throw new ActionRefused($reason);
        }
    }
}
