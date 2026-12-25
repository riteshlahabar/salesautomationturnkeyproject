<?php

namespace Modules\Proposal\Enums;

use Filament\Support\Contracts\HasLabel;

/** Why a client said no. From what the PDF asks to learn: budget, competitors, requirements and objections. */
enum LostReason: string implements HasLabel
{
    case PriceTooHigh = 'price_too_high';
    case NoBudget = 'no_budget';
    case Competitor = 'competitor';
    case DoesNotFit = 'does_not_fit';
    case NotNow = 'not_now';
    case NoAnswer = 'no_answer';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::PriceTooHigh => 'Price too high',
            self::NoBudget => 'No budget',
            self::Competitor => 'Chose a competitor',
            self::DoesNotFit => 'Does not fit the needs',
            self::NotNow => 'Not now, maybe later',
            self::NoAnswer => 'No answer from the client',
            self::Other => 'Other reason',
        };
    }
}
