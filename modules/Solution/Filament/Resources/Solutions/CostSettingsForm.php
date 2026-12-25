<?php

namespace Modules\Solution\Filament\Resources\Solutions;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Modules\Solution\Enums\PricingKey;
use Modules\Solution\Enums\PricingUnit;
use Modules\Solution\Rules\ReadableSetting;

final class CostSettingsForm
{
    /** @return list<Section> */
    public static function sections(): array
    {
        return [
            self::section('Work', 'What one hour of work costs us.', [
                PricingKey::DeveloperHour, PricingKey::DesignerHour, PricingKey::TesterHour, PricingKey::ProjectManagerHour,
            ]),
            self::section('Server and outside services', 'Added to the cost of the work.', [PricingKey::Server, PricingKey::ThirdParty]),
            self::section('Margin', 'The part of the price that is left after our cost.', [PricingKey::Margin]),
            self::section('Factors', '100% leaves the price as it is, 110% makes it one tenth higher.', [
                PricingKey::ComplexityLow, PricingKey::ComplexityMedium, PricingKey::ComplexityHigh, PricingKey::ComplexityVeryHigh,
                PricingKey::ImpactLow, PricingKey::ImpactMedium, PricingKey::ImpactHigh,
            ]),
            self::section('Negotiation', 'Never below the minimum price or our own cost.', [PricingKey::TargetDiscount, PricingKey::LargestDiscount]),
            self::section('Payments', 'Together they must be 100%.', PricingKey::milestones()),
        ];
    }

    /** @param  list<PricingKey>  $keys */
    private static function section(string $heading, string $description, array $keys): Section
    {
        return Section::make($heading)->description($description)->columns(2)->schema(array_map(self::field(...), $keys));
    }

    private static function field(PricingKey $key): TextInput
    {
        $field = TextInput::make($key->value)->label($key->label())->required()->rule(new ReadableSetting($key));

        return $key->unit() === PricingUnit::Paise
            ? $field->prefix('₹')->inputMode('decimal')
            : $field->suffix('%')->inputMode('numeric');
    }
}
