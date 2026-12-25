<?php

namespace Modules\Research\Services;

use LogicException;
use Modules\Research\Enums\ScoreCategory;
use Modules\Research\Prompts\ScorePrompt;

/** Reads config/research.php and refuses settings that would give a wrong score. */
class ScoreSettings
{
    public const EVIDENCE = 'evidence_confidence';

    public function check(): void
    {
        $this->weights();
        $this->qualify();
    }

    /** @return array<string, int> */
    public function weights(): array
    {
        $weights = config('research.score.weights');
        $names = [...array_keys(ScorePrompt::PARTS), self::EVIDENCE];
        $areWhole = $weights === array_filter($weights, fn (mixed $weight): bool => is_int($weight) && $weight >= 0);

        if (! $areWhole || array_diff($names, array_keys($weights)) !== [] || count($weights) !== count($names) || array_sum($weights) !== 100) {
            throw new LogicException('research.score.weights must hold the seven parts as whole numbers that add up to 100.');
        }

        return $weights;
    }

    public function qualify(): int
    {
        $score = filter_var(config('research.score.qualify'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);

        return $score !== false ? $score : throw new LogicException('RESEARCH_QUALIFY_SCORE must be a whole number from 1 to 100.');
    }

    public function category(int $total, int $supportedWeight): ScoreCategory
    {
        if ($supportedWeight < config('research.score.minimum_supported_weight')) {
            return ScoreCategory::ResearchRequired;
        }

        $lowest = config('research.score.categories');

        return match (true) {
            $total >= $lowest['high_priority'] => ScoreCategory::HighPriority,
            $total >= $lowest['strong'] => ScoreCategory::Strong,
            $total >= $lowest['potential'] => ScoreCategory::Potential,
            $total >= $lowest['low_priority'] => ScoreCategory::LowPriority,
            default => ScoreCategory::NotSuitable,
        };
    }
}
