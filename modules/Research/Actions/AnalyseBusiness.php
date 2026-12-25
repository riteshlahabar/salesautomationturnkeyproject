<?php

namespace Modules\Research\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Ai\Contracts\AiClient;
use Modules\Audit\Services\AuditRecorder;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Enums\Confidence;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Research\Enums\Topic;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\ResearchDossier;
use Modules\Research\Prompts\AnalysisPrompt;
use Modules\Research\Repositories\DossierRepository;
use Modules\Research\Services\EvidenceResolver;
use Modules\Research\Web\InjectionFilter;

/** Step 3, stronger model: conclusions, likely workflows, technology opportunities and conflicts. */
class AnalyseBusiness
{
    private const MOST_CONCLUSIONS = 20;

    private const MOST_OPPORTUNITIES = 6;

    public function __construct(
        private readonly AiClient $ai,
        private readonly EvidenceResolver $evidence,
        private readonly InjectionFilter $filter,
        private readonly DossierRepository $dossiers,
        private readonly AuditRecorder $audit,
    ) {}

    public function handle(ResearchDossier $dossier): void
    {
        $facts = $this->dossiers->claims($dossier);
        $result = $this->ai->structured(AnalysisPrompt::request($dossier->business, $facts));
        $answer = $result->data;

        DB::transaction(function () use ($dossier, $facts, $answer, $result): void {
            foreach (array_slice($answer['conclusions'], 0, self::MOST_CONCLUSIONS) as $conclusion) {
                $this->saveConclusion($dossier, $facts, $conclusion);
            }

            foreach (array_slice($answer['opportunities'], 0, self::MOST_OPPORTUNITIES) as $opportunity) {
                $this->saveOpportunity($dossier, $facts, $opportunity);
            }

            $conflicts = $this->markConflicts($facts, $answer['conflicts']);
            $dossier->analysed_at = now();
            $this->dossiers->addLimitations($dossier, [...$conflicts, ...$this->missing($dossier)]);
            $this->audit->madeByAi($dossier, 'Analysis', $result->usageId);
        });
    }

    /**
     * @param  Collection<int, ResearchClaim>  $facts
     * @param  array{topic: string, statement: string, basis: list<string>, confidence: string}  $conclusion
     */
    private function saveConclusion(ResearchDossier $dossier, Collection $facts, array $conclusion): void
    {
        $topic = Topic::from($conclusion['topic']);
        $evidence = $this->evidence->resolve($conclusion['basis'], $facts);
        $isUnprovenCompetitor = $topic === Topic::Competitor
            && ! $facts->only($evidence->claimIds)->contains(fn (ResearchClaim $fact): bool => $fact->isCompetitorFact());

        if ($isUnprovenCompetitor || trim($this->filter->clean($conclusion['statement'])) === '') {
            return;
        }

        $dossier->claims()->create([
            'section' => $topic->section(),
            'topic' => $topic,
            'statement' => Str::limit($conclusion['statement'], 500),
            'kind' => $evidence->kind(),
            'confidence' => $evidence->confidence(Confidence::from($conclusion['confidence'])),
            'evidence_claim_ids' => $evidence->claimIds,
            'is_based_on_upload' => $evidence->isBasedOnUpload,
        ]);
    }

    /**
     * @param  Collection<int, ResearchClaim>  $facts
     * @param  array<string, mixed>  $opportunity
     */
    private function saveOpportunity(ResearchDossier $dossier, Collection $facts, array $opportunity): void
    {
        $evidence = $this->evidence->resolve($opportunity['basis'], $facts);

        $dossier->opportunities()->create([
            'category' => OpportunityCategory::from($opportunity['category']),
            'title' => Str::limit($opportunity['title'], 200),
            'description' => Str::limit($opportunity['description'], 1000),
            'rationale' => Str::limit($opportunity['rationale'], 1000),
            'impact' => Str::limit($opportunity['impact'], 1000),
            'kind' => $evidence->kind(),
            'confidence' => $evidence->confidence(Confidence::from($opportunity['confidence'])),
            'evidence_claim_ids' => $evidence->claimIds,
            'is_based_on_upload' => $evidence->isBasedOnUpload,
        ]);
    }

    /**
     * @param  Collection<int, ResearchClaim>  $facts
     * @param  list<array{claims: list<string>, note: string}>  $conflicts
     * @return list<string>
     */
    private function markConflicts(Collection $facts, array $conflicts): array
    {
        $notes = [];

        foreach ($conflicts as $conflict) {
            $ids = $this->evidence->resolve($conflict['claims'], $facts)->claimIds;

            if (count($ids) > 1) {
                $facts->only($ids)->each(fn (ResearchClaim $claim): bool => $claim->update(['is_conflicting' => true]));
                $notes[] = 'Conflicting information: '.Str::limit($conflict['note'], 300);
            }
        }

        return $notes;
    }

    /** @return list<string> Gaps are worked out by code, so none can be left out */
    private function missing(ResearchDossier $dossier): array
    {
        $claims = $this->dossiers->claims($dossier);
        $known = $claims->where('kind', '!=', ClaimKind::Assumption)->pluck('topic')->all();
        $gaps = array_filter(Topic::expected(), fn (Topic $topic): bool => ! in_array($topic, $known, true));
        $names = array_map(fn (Topic $topic): string => str_replace('_', ' ', $topic->value), $gaps);

        return array_values(array_filter([
            $names === [] ? null : 'Nothing reliable was found about: '.implode(', ', $names).'.',
            $claims->contains(fn (ResearchClaim $claim): bool => $claim->isCompetitorFact())
                ? null
                : 'No reliable information about competitors is available, so there is no comparison.',
        ]));
    }
}
