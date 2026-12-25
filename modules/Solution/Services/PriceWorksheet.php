<?php

namespace Modules\Solution\Services;

use Illuminate\Support\Collection;
use Modules\Catalogue\Models\MinimumPrice;
use Modules\Shared\Support\Money;
use Modules\Solution\Data\MinimumPriceChoice;
use Modules\Solution\Data\PricingRates;
use Modules\Solution\Data\WorkCost;
use Modules\Solution\Enums\CalculationKind;
use Modules\Solution\Enums\ImpactLevel;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Models\Solution;
use Modules\Solution\Models\SolutionModule;

/** Works out one line of the price history, with the reasons behind it. */
class PriceWorksheet
{
    public function __construct(
        private readonly WorkCosting $costing,
        private readonly PriceCalculator $calculator,
        private readonly MinimumPriceResolver $minimumPrices,
        private readonly SolutionKinds $kinds,
    ) {}

    /**
     * @param  MinimumPriceChoice  $minimum  With a price
     * @param  Collection<int, MinimumPrice>  $activePrices  By id
     * @return array<string, mixed> Fields of a PriceCalculation
     */
    public function calculate(Solution $solution, MinimumPriceChoice $minimum, Collection $activePrices, PricingRates $rates): array
    {
        $main = $solution->modules->where('is_optional', false);
        $impact = $this->impact($solution);
        $cost = $this->costing->forMain($main, $rates);
        $minimumPaise = $minimum->price->minimum_price_paise;
        $price = $this->calculator->price($cost->total(), $rates, $solution->complexity, $impact, $minimumPaise);

        return [
            'kind' => CalculationKind::Calculated,
            ...$this->calculator->terms($price, $cost->total(), $minimumPaise, $rates)->toArray(),
            'minimum_price_id' => $minimum->price->id,
            'minimum_price_paise' => $minimumPaise,
            'cost_paise' => $cost->total(),
            'cost_parts' => $cost->toArray(),
            'optional_modules' => $this->optionalModules($solution, $main, $activePrices, $rates, $impact),
            'assumptions' => $this->assumptions($solution, $cost, $minimum, $impact, $rates),
            'settings' => $rates->values,
        ];
    }

    /**
     * @param  Collection<int, SolutionModule>  $main
     * @param  Collection<int, MinimumPrice>  $activePrices
     * @return list<array{module_id: int, cost_paise: int, minimum_price_paise: int, price_paise: int}>
     */
    private function optionalModules(Solution $solution, Collection $main, Collection $activePrices, PricingRates $rates, ImpactLevel $impact): array
    {
        return $solution->modules->where('is_optional', true)->map(function (SolutionModule $module) use ($solution, $main, $activePrices, $rates, $impact): array {
            $cost = $this->costing->forOptional($module, $main, $rates)->total();
            $minimum = $this->minimumPrices->resolve($activePrices, $module->minimum_price_ids, $this->kinds->ofOptional($solution, $module));
            $minimumPaise = $minimum->price->minimum_price_paise ?? 0;

            return [
                'module_id' => $module->id,
                'cost_paise' => $cost,
                'minimum_price_paise' => $minimumPaise,
                'price_paise' => $this->calculator->price($cost, $rates, $solution->complexity, $impact, $minimumPaise),
            ];
        })->values()->all();
    }

    private function impact(Solution $solution): ImpactLevel
    {
        $points = collect($solution->dossier->score?->dimensions)->firstWhere('name', 'business_potential')['points'] ?? 0;

        return ImpactLevel::fromPoints($points);
    }

    /** @return list<string> */
    private function assumptions(Solution $solution, WorkCost $cost, MinimumPriceChoice $minimum, ImpactLevel $impact, PricingRates $rates): array
    {
        $hours = array_sum($cost->hours);

        return [
            "The {$hours} hours of work are an estimate by the AI.",
            'Server cost is for one year: '.Money::format($cost->serverPaise).'. Third-party services: '.Money::format($cost->thirdPartyPaise)
                .', a fixed amount for each one, not a real quotation.',
            "Margin {$rates->get(PricingKey::Margin)}%, complexity {$solution->complexity->value} x{$rates->get($solution->complexity->factor())}%, "
                ."business impact {$impact->value} x{$rates->get($impact->factor())}% (from the research score).",
            $minimum->explanation,
        ];
    }
}
