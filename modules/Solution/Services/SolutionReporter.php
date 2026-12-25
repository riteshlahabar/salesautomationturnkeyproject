<?php

namespace Modules\Solution\Services;

use Modules\Access\Models\User;
use Modules\Solution\Data\SolutionReport;
use Modules\Solution\Enums\FlagKind;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\SolutionRepository;

/** Leaves out hours, cost, margin and the price history for a user without the right to them. */
class SolutionReporter
{
    public function __construct(
        private readonly SolutionRepository $solutions,
        private readonly PriceRights $rights,
    ) {}

    public function forUser(User $user, int $solutionId): SolutionReport
    {
        $solution = $this->solutions->withDesign($solutionId);
        $seesCosts = $this->rights->allows($user);
        $price = $solution->currentPrice()->first();

        return new SolutionReport(
            $solution,
            $solution->dossier->claims->keyBy('id'),
            $solution->dossier->opportunities->keyBy('id'),
            $this->flags($solution, $seesCosts),
            $price?->price_paise,
            array_column($price->optional_modules ?? [], 'price_paise', 'module_id'),
            $seesCosts ? $this->solutions->priceHistory($solution) : null,
        );
    }

    /**
     * Hours are what our cost is worked out from.
     *
     * @return list<array{kind: FlagKind, text: string}>
     */
    private function flags(Solution $solution, bool $seesCosts): array
    {
        $flags = array_map(fn (array $flag): array => [...$flag, 'kind' => FlagKind::from($flag['kind'])], $solution->flags);

        return array_values(array_filter($flags, fn (array $flag): bool => $seesCosts || $flag['kind'] !== FlagKind::Hours));
    }
}
