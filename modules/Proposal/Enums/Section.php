<?php

namespace Modules\Proposal\Enums;

use Filament\Support\Contracts\HasLabel;

/** Where a statement about the business stands in the proposal. */
enum Section: string implements HasLabel
{
    case Understanding = 'understanding';
    case DigitalCheck = 'digital_check';
    case Opportunity = 'opportunity';
    case Offer = 'offer';
    case Serve = 'serve';
    case Value = 'value';
    case Goal = 'goal';

    /** The four questions that the portal asks about a business. */
    public const array ANSWERS = [self::Offer, self::Serve, self::Value, self::Goal];

    public function getLabel(): string
    {
        return match ($this) {
            self::Understanding => 'About the business',
            self::DigitalCheck => 'Digital presence today',
            self::Opportunity => 'Opportunity',
            self::Offer => 'What they offer',
            self::Serve => 'Who they serve',
            self::Value => 'What customers value',
            self::Goal => 'What they want to achieve',
        };
    }

    /** What could be better and what the owner wants is always our own view, however sure the research is. */
    public function canBeFact(): bool
    {
        return $this !== self::Opportunity && $this !== self::Goal;
    }

    public function mostStatements(): int
    {
        return in_array($this, self::ANSWERS, true) ? 2 : 4;
    }
}
