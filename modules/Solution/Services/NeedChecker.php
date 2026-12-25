<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Collection;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Models\TechnologyOpportunity;
use Modules\Research\Services\EvidenceResolver;
use Modules\Solution\Data\Flags;
use Modules\Solution\Enums\FlagKind;
use Modules\Solution\Support\Reference;

/** Keeps only needs that rest on a real claim or opportunity of this dossier. */
class NeedChecker
{
    private const int MOST = 8;

    public function __construct(
        private readonly EvidenceResolver $evidence,
        private readonly ClientText $text,
    ) {}

    /**
     * @param  list<array{id: string, title: string, description: string, opportunities: list<string>, basis: list<string>}>  $answer
     * @param  Collection<int, ResearchClaim>  $claims  By id
     * @param  Collection<int, TechnologyOpportunity>  $opportunities  By id
     * @return list<array{key: string, title: string, description: string, opportunity_ids: list<int>, claim_ids: list<int>}>
     */
    public function check(array $answer, Collection $claims, Collection $opportunities, Flags $flags): array
    {
        $needs = [];

        foreach (array_slice($answer, 0, self::MOST) as $need) {
            $key = $this->key($need['id']);
            $title = $this->text->clean($need['title'], 200);
            $opportunityIds = array_values(array_filter(Reference::readAll('O', $need['opportunities']), $opportunities->has(...)));
            $evidence = $this->evidence->resolve($need['basis'], $claims);

            if ($title === '' || isset($needs[$key]) || ($opportunityIds === [] && $evidence->claimIds === [])) {
                $flags->add(FlagKind::LeftOut, "A need was left out because nothing in the research supports it: \"{$title}\".");

                continue;
            }

            if (! $evidence->isSupported && ! $this->hasRealOpportunity($opportunities, $opportunityIds)) {
                $flags->add(FlagKind::WeakEvidence, "The need \"{$title}\" rests only on assumptions.");
            }

            $needs[$key] = [
                'key' => $key,
                'title' => $title,
                'description' => $this->text->clean($need['description'], 500),
                'opportunity_ids' => $opportunityIds,
                'claim_ids' => $evidence->claimIds,
            ];
        }

        return array_values($needs);
    }

    public function key(string $id): string
    {
        return mb_strtoupper(mb_substr(trim($id), 0, 10));
    }

    /**
     * @param  Collection<int, TechnologyOpportunity>  $opportunities
     * @param  list<int>  $ids
     */
    private function hasRealOpportunity(Collection $opportunities, array $ids): bool
    {
        return $opportunities->only($ids)->contains(
            fn (TechnologyOpportunity $opportunity): bool => $opportunity->kind !== ClaimKind::Assumption,
        );
    }
}
