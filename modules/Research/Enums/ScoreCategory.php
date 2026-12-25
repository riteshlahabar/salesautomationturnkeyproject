<?php

namespace Modules\Research\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum ScoreCategory: string implements HasLabel
{
    use LabelFromValue;

    case HighPriority = 'high_priority';
    case Strong = 'strong';
    case Potential = 'potential';
    case ResearchRequired = 'research_required';
    case LowPriority = 'low_priority';
    case NotSuitable = 'not_suitable';

    public function nextAction(bool $isQualified): string
    {
        return match (true) {
            $this === self::ResearchRequired => 'Collect more information, for example the website or a contact person, then research again.',
            $isQualified => 'Prepare a solution and a price.',
            $this === self::LowPriority => 'Keep for later.',
            $this === self::NotSuitable => 'Do not contact.',
            default => 'Ask the business about its needs before preparing a proposal.',
        };
    }
}
