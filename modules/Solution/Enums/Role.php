<?php

namespace Modules\Solution\Enums;

/** Who does the work. */
enum Role: string
{
    case Developer = 'developer';
    case Designer = 'designer';
    case Tester = 'tester';
    case ProjectManager = 'project_manager';

    public function hourCost(): PricingKey
    {
        return match ($this) {
            self::Developer => PricingKey::DeveloperHour,
            self::Designer => PricingKey::DesignerHour,
            self::Tester => PricingKey::TesterHour,
            self::ProjectManager => PricingKey::ProjectManagerHour,
        };
    }

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
