<?php

namespace Modules\Leads\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

/**
 * The furthest step a business has reached. The order of the cases is the order of the steps.
 */
enum BusinessStatus: string implements HasColor, HasLabel
{
    use LabelFromValue;

    case Added = 'added';
    /** Researched, but the score is too low for a solution. */
    case NotQualified = 'not_qualified';
    case Qualified = 'qualified';
    case SolutionReady = 'solution_ready';
    case DemoReady = 'demo_ready';
    case ProposalReady = 'proposal_ready';
    case ProposalSent = 'proposal_sent';
    case ProposalOpened = 'proposal_opened';
    case HighInterest = 'high_interest';
    case MeetingBooked = 'meeting_booked';

    public function isAfter(self $other): bool
    {
        return $this->position() > $other->position();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Added => 'gray',
            self::NotQualified => 'warning',
            self::Qualified, self::SolutionReady, self::DemoReady, self::ProposalReady => 'info',
            self::ProposalSent, self::ProposalOpened => 'primary',
            self::HighInterest, self::MeetingBooked => 'success',
        };
    }

    private function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
