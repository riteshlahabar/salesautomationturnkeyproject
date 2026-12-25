<?php

namespace Tests\Unit\Solution;

use Modules\Solution\Data\PricingRates;
use Modules\Solution\Enums\Complexity;
use Modules\Solution\Enums\ImpactLevel;
use Modules\Solution\Exceptions\WrongPricingSettings;
use Modules\Solution\Services\PriceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PriceCalculatorTest extends TestCase
{
    #[DataProvider('prices')]
    public function test_the_price_comes_from_cost_margin_complexity_and_impact(int $cost, Complexity $complexity, ImpactLevel $impact, int $minimum, int $expected): void
    {
        $this->assertSame($expected * 100, (new PriceCalculator)->price($cost * 100, new PricingRates, $complexity, $impact, $minimum * 100));
    }

    /** @return array<string, array{int, Complexity, ImpactLevel, int, int}> In rupees; the margin is 40% */
    public static function prices(): array
    {
        return [
            'margin only' => [60_000, Complexity::Low, ImpactLevel::Low, 0, 100_000],
            'with factors: 1,00,000 x 1.25 x 1.15 = 1,43,750' => [60_000, Complexity::High, ImpactLevel::High, 0, 144_000],
            'one rupee more goes to the next thousand' => [60_001, Complexity::Low, ImpactLevel::Low, 0, 101_000],
            'below the minimum price' => [60_000, Complexity::Low, ImpactLevel::Low, 200_000, 200_000],
            'an odd minimum price is rounded up, not down' => [0, Complexity::Low, ImpactLevel::Low, 25_001, 26_000],
        ];
    }

    #[DataProvider('amounts')]
    public function test_the_terms_stay_between_the_minimum_and_the_price(int $price, int $cost, int $minimum): void
    {
        $terms = (new PriceCalculator)->terms($price * 100, $cost * 100, $minimum * 100, new PricingRates);

        $this->assertGreaterThanOrEqual($minimum * 100, $terms->negotiationLowPaise);
        $this->assertGreaterThanOrEqual(min($price, $cost) * 100, $terms->negotiationLowPaise);
        $this->assertGreaterThanOrEqual($terms->negotiationLowPaise, $terms->targetClosePaise);
        $this->assertGreaterThanOrEqual($terms->targetClosePaise, $terms->pricePaise);
        $this->assertSame($price * 100, array_sum(array_column($terms->milestones, 'amount_paise')));
        $this->assertSame(($price - $cost) * 100, $terms->grossMarginPaise);

        foreach ($terms->milestones as $milestone) {
            $this->assertSame(0, $milestone['amount_paise'] % 100);
        }
    }

    /** @return array<string, array{int, int, int}> In rupees */
    public static function amounts(): array
    {
        return [
            'usual' => [500_000, 250_000, 200_000],
            'the price is the minimum' => [200_000, 50_000, 200_000],
            'just above the minimum' => [205_000, 50_000, 200_000],
            'the minimum is not a round amount' => [200_500, 50_000, 200_500],
            'our cost is above the minimum' => [300_000, 290_000, 200_000],
            'set by hand below our cost' => [210_000, 290_000, 200_000],
            'an amount that does not divide' => [333_337, 100_000, 25_000],
        ];
    }

    public function test_the_usual_terms(): void
    {
        $terms = (new PriceCalculator)->terms(500_000_00, 300_000_00, 200_000_00, new PricingRates);

        $this->assertSame([475_000_00, 450_000_00, 4000], [$terms->targetClosePaise, $terms->negotiationLowPaise, $terms->grossMarginBasisPoints]);
        $this->assertSame([200_000_00, 200_000_00, 100_000_00], array_column($terms->milestones, 'amount_paise'));
    }

    public function test_a_payment_of_zero_percent_is_left_out(): void
    {
        $rates = new PricingRates(['milestone_start' => 67, 'milestone_review' => 33, 'milestone_delivery' => 0]);

        $terms = (new PriceCalculator)->terms(100_001_00, 0, 0, $rates);

        $this->assertSame([67_000_00, 33_001_00], array_column($terms->milestones, 'amount_paise'));
    }

    /** @param  array<string, int>  $saved */
    #[DataProvider('wrongSettings')]
    public function test_wrong_settings_never_give_a_price(array $saved, string $message): void
    {
        $this->expectException(WrongPricingSettings::class);
        $this->expectExceptionMessage($message);

        new PricingRates($saved);
    }

    /** @return array<string, array{array<string, int>, string}> */
    public static function wrongSettings(): array
    {
        return [
            'margin of 100%' => [['margin' => 100], 'Gross margin in the price must be from 0% to 90%.'],
            'free developer' => [['developer_hour' => 0], 'Developer cost per hour must be from ₹1 to ₹1,00,000.'],
            'factor that makes it cheaper' => [['complexity_low' => 50], 'Factor for low complexity'],
            'payments' => [['milestone_start' => 50], 'The payments must add up to 100%.'],
            'target below the largest discount' => [['target_discount' => 20], 'The target close price'],
        ];
    }
}
