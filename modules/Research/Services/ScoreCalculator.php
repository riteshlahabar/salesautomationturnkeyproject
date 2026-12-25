<?php

namespace Modules\Research\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Research\Enums\ClaimKind;
use Modules\Research\Enums\Confidence;
use Modules\Research\Enums\ScoreCategory;
use Modules\Research\Models\ResearchClaim;
use Modules\Research\Prompts\ScorePrompt;

/** Turns the parts judged by the AI into the score. All sums are made here, with whole numbers. */
class ScoreCalculator
{
    public function __construct(
        private readonly ScoreSettings $settings,
        private readonly EvidenceResolver $evidence,
    ) {}

    /**
     * @param  array<string, array{points: int, reason: string, basis: list<string>}>  $parts
     * @param  Collection<int, ResearchClaim>  $claims
     * @return array<string, mixed> Fields of an OpportunityScore
     */
    public function calculate(array $parts, Collection $claims): array
    {
        $dimensions = [];

        foreach (array_keys(ScorePrompt::PARTS) as $name) {
            $dimensions[$name] = $this->dimension($name, $parts[$name], $claims);
        }

        $dimensions[ScoreSettings::EVIDENCE] = $this->evidenceDimension($claims);
        $total = intdiv(array_sum(array_map(fn (array $part): int => $part['points'] * $part['weight'], $dimensions)) + 50, 100);
        $supportedWeight = array_sum(array_column(array_filter($dimensions, fn (array $part): bool => $part['is_supported']), 'weight'));
        $category = $this->settings->category($total, $supportedWeight);
        $isQualified = $category !== ScoreCategory::ResearchRequired && $total >= $this->settings->qualify();

        return [
            'total' => $total,
            'category' => $category,
            'confidence' => Confidence::fromPoints($dimensions[ScoreSettings::EVIDENCE]['points']),
            'explanation' => $this->explanation($total, $supportedWeight, $dimensions),
            'next_action' => $category->nextAction($isQualified),
            'is_qualified' => $isQualified,
            'dimensions' => array_values($dimensions),
        ];
    }

    /**
     * @param  array{points: int, reason: string, basis: list<string>}  $part
     * @param  Collection<int, ResearchClaim>  $claims
     * @return array<string, mixed>
     */
    private function dimension(string $name, array $part, Collection $claims): array
    {
        $evidence = $this->evidence->resolve($part['basis'], $claims);
        $isSupported = $name === 'competitive_gap'
            ? $claims->only($evidence->claimIds)->contains(fn (ResearchClaim $claim): bool => $claim->isCompetitorFact())
            : $evidence->isSupported;
        $highest = $isSupported ? 100 : config('research.score.unsupported_maximum');

        return [
            'name' => $name,
            'weight' => $this->settings->weights()[$name],
            'points' => max(0, min($highest, $part['points'])),
            'reason' => Str::limit($part['reason'], 500),
            'evidence_claim_ids' => $evidence->claimIds,
            'is_based_on_upload' => $evidence->isBasedOnUpload,
            'is_supported' => $isSupported,
        ];
    }

    /**
     * Counted, not judged: a verified fact is worth 100, an inference 50, an assumption or conflicting claim 0.
     *
     * @param  Collection<int, ResearchClaim>  $claims
     * @return array<string, mixed>
     */
    private function evidenceDimension(Collection $claims): array
    {
        $usable = $claims->where('is_conflicting', false);
        $verified = $usable->where('kind', ClaimKind::VerifiedFact);
        $inferences = $usable->where('kind', ClaimKind::Inference);
        $points = $claims->isEmpty() ? 0 : intdiv($verified->count() * 100 + $inferences->count() * 50, $claims->count());

        return [
            'name' => ScoreSettings::EVIDENCE,
            'weight' => $this->settings->weights()[ScoreSettings::EVIDENCE],
            'points' => $points,
            'reason' => "{$verified->count()} of {$claims->count()} claims are verified facts, {$inferences->count()} are inferences.",
            'evidence_claim_ids' => $verified->keys()->all(),
            'is_based_on_upload' => false,
            'is_supported' => $verified->isNotEmpty(),
        ];
    }

    /** @param  array<string, array<string, mixed>>  $dimensions */
    private function explanation(int $total, int $supportedWeight, array $dimensions): string
    {
        $byShare = collect($dimensions)->sortByDesc(fn (array $part): int => $part['points'] * $part['weight']);
        $label = fn (array $part): string => str_replace('_', ' ', $part['name'])." {$part['points']}/100";
        $unsupported = $byShare->where('is_supported', false)->map(fn (array $part): string => str_replace('_', ' ', $part['name']));

        return implode(' ', array_filter([
            "Total {$total} of 100.",
            'Adds most: '.$byShare->take(2)->map($label)->implode(', ').'.',
            'Adds least: '.$byShare->reverse()->take(2)->map($label)->implode(', ').'.',
            "Parts with evidence cover {$supportedWeight}% of the score.",
            $unsupported->isEmpty() ? null : 'Without evidence, so limited: '.$unsupported->implode(', ').'.',
        ]));
    }
}
