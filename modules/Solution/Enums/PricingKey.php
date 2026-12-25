<?php

namespace Modules\Solution\Enums;

/** Every cost setting: its name, unit, starting value and allowed range. Values are whole numbers. */
enum PricingKey: string
{
    case DeveloperHour = 'developer_hour';
    case DesignerHour = 'designer_hour';
    case TesterHour = 'tester_hour';
    case ProjectManagerHour = 'project_manager_hour';
    case Server = 'server';
    case ThirdParty = 'third_party';
    case Margin = 'margin';
    case ComplexityLow = 'complexity_low';
    case ComplexityMedium = 'complexity_medium';
    case ComplexityHigh = 'complexity_high';
    case ComplexityVeryHigh = 'complexity_very_high';
    case ImpactLow = 'impact_low';
    case ImpactMedium = 'impact_medium';
    case ImpactHigh = 'impact_high';
    case TargetDiscount = 'target_discount';
    case LargestDiscount = 'largest_discount';
    case MilestoneStart = 'milestone_start';
    case MilestoneReview = 'milestone_review';
    case MilestoneDelivery = 'milestone_delivery';

    public function label(): string
    {
        return match ($this) {
            self::DeveloperHour => 'Developer cost per hour',
            self::DesignerHour => 'Designer cost per hour',
            self::TesterHour => 'Tester cost per hour',
            self::ProjectManagerHour => 'Project manager cost per hour',
            self::Server => 'Server cost for the first year',
            self::ThirdParty => 'Cost for each third-party service',
            self::Margin => 'Gross margin in the price',
            self::ComplexityLow => 'Factor for low complexity',
            self::ComplexityMedium => 'Factor for medium complexity',
            self::ComplexityHigh => 'Factor for high complexity',
            self::ComplexityVeryHigh => 'Factor for very high complexity',
            self::ImpactLow => 'Factor for low business impact',
            self::ImpactMedium => 'Factor for medium business impact',
            self::ImpactHigh => 'Factor for high business impact',
            self::TargetDiscount => 'Target close price below the quotation',
            self::LargestDiscount => 'Largest discount in a negotiation',
            self::MilestoneStart => 'Payment with the order',
            self::MilestoneReview => 'Payment after review of the working system',
            self::MilestoneDelivery => 'Payment on delivery',
        };
    }

    public function unit(): PricingUnit
    {
        return match ($this) {
            self::DeveloperHour, self::DesignerHour, self::TesterHour, self::ProjectManagerHour,
            self::Server, self::ThirdParty => PricingUnit::Paise,
            default => PricingUnit::Percent,
        };
    }

    /** The PDF gives no values for these; they are a first guess that the user can change. */
    public function startingValue(): int
    {
        return match ($this) {
            self::DeveloperHour => 400_00,
            self::DesignerHour => 350_00,
            self::TesterHour => 300_00,
            self::ProjectManagerHour => 500_00,
            self::Server => 12_000_00,
            self::ThirdParty => 5_000_00,
            self::Margin => 40,
            self::ComplexityLow, self::ImpactLow => 100,
            self::ComplexityMedium => 110,
            self::ComplexityHigh => 125,
            self::ComplexityVeryHigh => 140,
            self::ImpactMedium => 105,
            self::ImpactHigh => 115,
            self::TargetDiscount => 5,
            self::LargestDiscount => 10,
            self::MilestoneStart, self::MilestoneReview => 40,
            self::MilestoneDelivery => 20,
        };
    }

    /** @return array{int, int} Lowest and highest value allowed */
    public function range(): array
    {
        return match (true) {
            in_array($this, [self::Server, self::ThirdParty], true) => [0, 1_00_00_000_00],
            $this->unit() === PricingUnit::Paise => [1_00, 1_00_000_00],
            $this === self::Margin => [0, 90],
            str_starts_with($this->value, 'complexity_'), str_starts_with($this->value, 'impact_') => [100, 300],
            in_array($this, [self::TargetDiscount, self::LargestDiscount], true) => [0, 50],
            default => [0, 100],
        };
    }

    /** @return list<self> In the order in which they are paid */
    public static function milestones(): array
    {
        return [self::MilestoneStart, self::MilestoneReview, self::MilestoneDelivery];
    }
}
