<?php

namespace Modules\Solution\Services;

use Modules\Solution\Data\PriceTerms;
use Modules\Solution\Data\PricingRates;
use Modules\Solution\Enums\Complexity;
use Modules\Solution\Enums\ImpactLevel;
use Modules\Solution\Enums\PricingKey;

/** The only place that works out a price. Whole numbers only, always rounded up. */
class PriceCalculator
{
    /** Prices are whole thousands of rupees. */
    private const int STEP_PAISE = 1_000_00;

    /** Cost + margin, times complexity and business impact, and never below the minimum price. */
    public function price(int $costPaise, PricingRates $rates, Complexity $complexity, ImpactLevel $impact, int $minimumPaise): int
    {
        $price = $this->divideUp($costPaise * 100, 100 - $rates->get(PricingKey::Margin));
        $price = $this->divideUp($price * $rates->get($complexity->factor()), 100);
        $price = $this->divideUp($price * $rates->get($impact->factor()), 100);

        return $this->roundUp(max($price, $minimumPaise));
    }

    public function terms(int $pricePaise, int $costPaise, int $minimumPaise, PricingRates $rates): PriceTerms
    {
        $margin = $pricePaise - $costPaise;

        return new PriceTerms(
            $pricePaise,
            $this->discounted($pricePaise, $rates->get(PricingKey::TargetDiscount), $costPaise, $minimumPaise),
            $this->discounted($pricePaise, $rates->get(PricingKey::LargestDiscount), $costPaise, $minimumPaise),
            $margin,
            intdiv($margin * 10_000, $pricePaise),
            $this->milestones($pricePaise, $rates),
        );
    }

    /** Never below the minimum price or our own cost, and never above the price itself. */
    private function discounted(int $pricePaise, int $percent, int $costPaise, int $minimumPaise): int
    {
        $discounted = $this->divideUp($pricePaise * (100 - $percent), 100);

        return min($pricePaise, $this->roundUp(max($discounted, $costPaise, $minimumPaise)));
    }

    /**
     * Whole rupees. The last payment takes what is left, so the payments always add up to the price.
     *
     * @return list<array{name: string, percent: int, amount_paise: int}>
     */
    private function milestones(int $pricePaise, PricingRates $rates): array
    {
        $milestones = [];

        foreach (PricingKey::milestones() as $key) {
            if ($rates->get($key) > 0) {
                $amount = intdiv($pricePaise * $rates->get($key), 100);
                $milestones[] = ['name' => $key->label(), 'percent' => $rates->get($key), 'amount_paise' => $amount - $amount % 100];
            }
        }

        $milestones[count($milestones) - 1]['amount_paise'] += $pricePaise - array_sum(array_column($milestones, 'amount_paise'));

        return $milestones;
    }

    private function roundUp(int $paise): int
    {
        return $this->divideUp($paise, self::STEP_PAISE) * self::STEP_PAISE;
    }

    private function divideUp(int $amount, int $by): int
    {
        return intdiv($amount + $by - 1, $by);
    }
}
