<?php

namespace Modules\Research\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Ai\Contracts\AiClient;
use Modules\Research\Enums\DossierStatus;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Prompts\ScorePrompt;
use Modules\Research\Repositories\DossierRepository;
use Modules\Research\Services\ScoreCalculator;

/** Step 4, cheap model: judges the parts of the score. Code makes the total and finishes the dossier. */
class ScoreOpportunity
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly ScoreCalculator $calculator,
        private readonly DossierRepository $dossiers,
    ) {}

    public function handle(ResearchDossier $dossier): void
    {
        $claims = $this->dossiers->claims($dossier);
        $opportunities = $dossier->opportunities()->orderBy('id')->get();
        $parts = $this->ai->structured(ScorePrompt::request($dossier->business, $claims, $opportunities))->data;

        DB::transaction(function () use ($dossier, $claims, $parts): void {
            $dossier->score()->create($this->calculator->calculate($parts, $claims));
            $dossier->update([
                'status' => $dossier->sources()->exists() ? DossierStatus::Completed : DossierStatus::Limited,
                'completed_at' => now(),
            ]);
        });
    }
}
