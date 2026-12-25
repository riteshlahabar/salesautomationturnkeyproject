<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Collection;
use Modules\Research\Enums\Confidence;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Services\EvidenceResolver;

/** Keeps only estimates that rest on a real claim and do not start from an invented figure. */
class ImpactChecker
{
    private const int MOST = 5;

    public function __construct(
        private readonly EvidenceResolver $evidence,
        private readonly ClientText $text,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $answer
     * @param  Collection<int, ResearchClaim>  $claims  By id
     * @return list<array<string, mixed>>
     */
    public function check(array $answer, Collection $claims): array
    {
        $impacts = [];

        foreach ($answer as $impact) {
            $evidence = $this->evidence->resolve($impact['basis'], $claims);
            $range = $this->text->clean($impact['range'], 200);
            $isProven = $evidence->claimIds !== [] && $evidence->isSupported
                && ! $this->hasUnknownNumber($impact['baseline'], $claims->only($evidence->claimIds));

            if ($range === '' || ! $isProven) {
                continue;
            }

            $impacts[] = [
                'measure' => $impact['measure'],
                'baseline' => $this->text->clean($impact['baseline'], 500),
                'assumptions' => $this->text->clean($impact['assumptions'], 500),
                'method' => $this->text->clean($impact['method'], 500),
                'range' => $range,
                'limitations' => $this->text->clean($impact['limitations'], 500),
                'confidence' => $evidence->confidence(Confidence::from($impact['confidence']))->value,
                'claim_ids' => $evidence->claimIds,
            ];
        }

        return array_slice($impacts, 0, self::MOST);
    }

    /** @param  Collection<int, ResearchClaim>  $claims */
    private function hasUnknownNumber(string $baseline, Collection $claims): bool
    {
        return array_diff($this->numbers($baseline), $this->numbers($claims->implode('statement', ' '))) !== [];
    }

    /** @return list<string> "1,200" and "1200" are the same number */
    private function numbers(string $text): array
    {
        preg_match_all('/\d+/', (string) preg_replace('/(?<=\d),(?=\d)/', '', $text), $found);

        return $found[0];
    }
}
