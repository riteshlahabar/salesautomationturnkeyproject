<?php

namespace Modules\Research\Actions;

use Modules\Leads\Actions\ReportBusinessStep;
use Modules\Leads\Enums\BusinessStatus;
use Modules\Research\Events\OpportunityQualified;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Services\ScoreSettings;

/** Runs the steps that are not finished yet. Every step saves its result and its time together. */
class RunResearch
{
    public function __construct(
        private readonly ScoreSettings $scoreSettings,
        private readonly ReadWebsite $readWebsite,
        private readonly ExtractFacts $extractFacts,
        private readonly AnalyseBusiness $analyseBusiness,
        private readonly ScoreOpportunity $scoreOpportunity,
        private readonly ReportBusinessStep $step,
    ) {}

    public function handle(int $dossierId): void
    {
        $dossier = ResearchDossier::query()->with('business')->find($dossierId);

        if ($dossier === null) {
            return;
        }

        if ($dossier->completed_at === null) {
            // Wrong settings must show up before anything is paid for.
            $this->scoreSettings->check();
            $this->runMissingSteps($dossier);
        }

        $this->announce($dossier);
    }

    private function runMissingSteps(ResearchDossier $dossier): void
    {
        if ($dossier->website_read_at === null) {
            $this->readWebsite->handle($dossier);
        }

        if ($dossier->facts_extracted_at === null) {
            $this->extractFacts->handle($dossier);
        }

        if ($dossier->analysed_at === null) {
            $this->analyseBusiness->handle($dossier);
        }

        $this->scoreOpportunity->handle($dossier);
    }

    private function announce(ResearchDossier $dossier): void
    {
        $score = $dossier->score()->first();

        if ($score === null) {
            return;
        }

        $this->step->handle($dossier->business_id, $score->is_qualified ? BusinessStatus::Qualified : BusinessStatus::NotQualified);

        if ($score->is_qualified && $score->announced_at === null) {
            event(new OpportunityQualified($dossier->business_id));
            $score->update(['announced_at' => now()]);
        }
    }
}
