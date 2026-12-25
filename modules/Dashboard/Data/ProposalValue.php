<?php

namespace Modules\Dashboard\Data;

/** First-time proposal value, in paise. */
final readonly class ProposalValue
{
    /**
     * @param  list<Count>  $byIndustry
     * @param  list<Count>  $bySolution
     */
    public function __construct(
        public int $today,
        public int $target,
        public int $period,
        public array $byIndustry,
        public array $bySolution,
    ) {}

    /** Can be more than 100. */
    public function percentOfTarget(): int
    {
        return $this->target < 1 ? 0 : intdiv($this->today * 100, $this->target);
    }
}
