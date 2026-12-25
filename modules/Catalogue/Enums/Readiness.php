<?php

namespace Modules\Catalogue\Enums;

use Filament\Support\Contracts\HasLabel;

enum Readiness: string implements HasLabel
{
    case ProductionReady = 'production_ready';
    case Configurable = 'configurable';
    case RequiresCustomisation = 'requires_customisation';
    case PrototypeOnly = 'prototype_only';
    case Simulated = 'simulated';
    case ResearchStage = 'research_stage';

    public function getLabel(): string
    {
        return match ($this) {
            self::ProductionReady => 'Production-ready',
            self::Configurable => 'Configurable',
            self::RequiresCustomisation => 'Requires customisation',
            self::PrototypeOnly => 'Prototype-only',
            self::Simulated => 'Simulated',
            self::ResearchStage => 'Research-stage concept',
        };
    }

    public static function fromLabel(string $label): ?self
    {
        foreach (self::cases() as $case) {
            if (mb_strtolower($case->getLabel()) === mb_strtolower($label)) {
                return $case;
            }
        }

        return null;
    }
}
