<?php

namespace Modules\Dashboard\Data;

use Illuminate\Support\Collection;
use Modules\Research\Models\ResearchDossier;

/** What the research and the solutions say now. A part is null when the user's role does not have its menu. */
final readonly class Opportunities
{
    /**
     * @param  Collection<int, ResearchDossier>|null  $best
     * @param  list<Count>|null  $scores
     * @param  list<Count>|null  $types
     * @param  list<Count>|null  $values  In paise
     * @param  list<Count>|null  $industries
     */
    public function __construct(
        public ?Collection $best,
        public ?array $scores,
        public ?array $types,
        public ?array $values,
        public ?array $industries,
    ) {}

    public function isHidden(): bool
    {
        return $this->best === null && $this->values === null && $this->industries === null;
    }
}
