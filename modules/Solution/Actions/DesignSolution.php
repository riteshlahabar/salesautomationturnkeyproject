<?php

namespace Modules\Solution\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Ai\Contracts\AiClient;
use Modules\Audit\Services\AuditRecorder;
use Modules\Research\Repositories\DossierRepository;
use Modules\Solution\Models\Solution;
use Modules\Solution\Prompts\SolutionPrompt;
use Modules\Solution\Repositories\CatalogueRepository;
use Modules\Solution\Services\DesignChecker;

/** Asks the stronger AI model once, checks the answer and saves it. There is no price yet. */
class DesignSolution
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly DossierRepository $dossiers,
        private readonly CatalogueRepository $catalogue,
        private readonly DesignChecker $checker,
        private readonly AuditRecorder $audit,
    ) {}

    public function handle(Solution $solution): void
    {
        $dossier = $solution->dossier;
        $claims = $this->dossiers->claims($dossier);
        $opportunities = $dossier->opportunities()->orderBy('id')->get()->keyBy('id');
        $answer = $this->ai->structured(SolutionPrompt::request($dossier, $claims, $opportunities, $this->catalogue->active()));

        DB::transaction(function () use ($solution, $dossier, $claims, $opportunities, $answer): void {
            // Read again: something can be switched off while the AI was thinking.
            $design = $this->checker->check($answer->data, $dossier, $claims, $opportunities, $this->catalogue->active());

            $solution->modules()->createMany($design->modules);
            $solution->update([...$design->solution, 'designed_at' => now()]);
            $this->audit->madeByAi($solution, 'Solution', $answer->usageId);
        });
    }
}
