<?php

namespace Modules\Solution\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Solution\Data\MinimumPriceChoice;
use Modules\Solution\Enums\SolutionStatus;
use Modules\Solution\Models\Solution;
use Modules\Solution\Repositories\CatalogueRepository;
use Modules\Solution\Repositories\PricingSettingRepository;
use Modules\Solution\Repositories\SolutionRepository;
use Modules\Solution\Services\MinimumPriceFinder;
use Modules\Solution\Services\PriceWorksheet;

/** Gives a designed solution its first price, or stops for a person when that is not safe. No AI here. */
class PriceSolution
{
    public function __construct(
        private readonly SolutionRepository $solutions,
        private readonly CatalogueRepository $catalogue,
        private readonly PricingSettingRepository $settings,
        private readonly MinimumPriceFinder $minimumPrice,
        private readonly PriceWorksheet $worksheet,
    ) {}

    public function handle(int $solutionId): Solution
    {
        return DB::transaction(function () use ($solutionId): Solution {
            $solution = $this->solutions->lock($solutionId);

            if ($solution->calculations()->exists()) {
                return $solution;
            }

            $solution->load(['modules', 'dossier.score', 'dossier.opportunities']);
            $activePrices = $this->catalogue->active()->minimumPrices;
            $minimum = $this->minimumPrice->for($solution, $activePrices);
            $problem = $this->problem($solution, $minimum);

            if ($problem !== null) {
                $solution->update(['status' => SolutionStatus::NeedsPerson, 'status_reason' => $problem]);

                return $solution;
            }

            $solution->calculations()->create($this->worksheet->calculate($solution, $minimum, $activePrices, $this->settings->rates()));
            $solution->update(['status' => SolutionStatus::Ready, 'status_reason' => null]);

            return $solution;
        });
    }

    private function problem(Solution $solution, MinimumPriceChoice $minimum): ?string
    {
        return match (true) {
            $solution->modules->where('is_optional', false)->isEmpty() => 'No module of the solution answers a need that the research supports.',
            $minimum->price === null => "{$minimum->explanation} Choose one before a price is given.",
            default => null,
        };
    }
}
