<?php

namespace Modules\Dashboard\Services;

use Modules\Dashboard\Data\Count;
use Modules\Dashboard\Data\Opportunities;
use Modules\Dashboard\Enums\Area;
use Modules\Dashboard\Repositories\OpportunityRepository;
use Modules\Dashboard\Support\TopCounts;
use Modules\Research\Enums\OpportunityCategory;
use Modules\Research\Enums\ScoreCategory;

/** Industries, scores, kinds of opportunity and prices. Only from saved research and solutions; nothing is guessed. */
class OpportunityOverview
{
    private const int BEST = 8;

    public function __construct(
        private readonly OpportunityRepository $opportunities,
        private readonly DashboardAccess $access,
    ) {}

    public function now(): Opportunities
    {
        $seesResearch = $this->access->allows(Area::Research);

        return new Opportunities(
            $seesResearch ? $this->opportunities->best(self::BEST, $this->hidesSent()) : null,
            $seesResearch ? $this->scores() : null,
            $seesResearch ? $this->types() : null,
            $this->access->allows(Area::Solutions) ? $this->values() : null,
            $this->access->allows(Area::Businesses) ? $this->industries() : null,
        );
    }

    /** Leaving them out says that they were sent, so only for those who may know it. */
    public function hidesSent(): bool
    {
        return $this->access->allows(Area::Proposals);
    }

    /** @return list<Count> From the best category to the worst, with the empty ones */
    private function scores(): array
    {
        $numbers = $this->opportunities->scoreCategories()->countBy();

        return $numbers->isEmpty() ? [] : array_map(
            fn (ScoreCategory $category): Count => new Count($category->getLabel(), $numbers->get($category->value, 0)),
            ScoreCategory::cases(),
        );
    }

    /** @return list<Count> */
    private function types(): array
    {
        return TopCounts::of($this->opportunities->opportunityKinds()
            ->map(fn (string $kind): array => [OpportunityCategory::from($kind)->getLabel(), 1]), 'Not known');
    }

    /** @return list<Count> */
    private function values(): array
    {
        return TopCounts::of($this->opportunities->solutionPrices()
            ->map(fn (object $price): array => [$price->solution, $price->price_paise]), 'Not known');
    }

    /** @return list<Count> */
    private function industries(): array
    {
        return TopCounts::of($this->opportunities->businessTypes()->map(fn (?string $type): array => [$type, 1]), 'No business type');
    }
}
