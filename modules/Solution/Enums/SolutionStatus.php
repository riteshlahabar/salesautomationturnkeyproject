<?php

namespace Modules\Solution\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum SolutionStatus: string implements HasColor, HasLabel
{
    use LabelFromValue;

    case Designing = 'designing';
    /** The design is saved, but a person must decide something before there is a price. */
    case NeedsPerson = 'needs_person';
    case Ready = 'ready';
    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::Designing => 'info',
            self::NeedsPerson => 'warning',
            self::Ready => 'success',
            self::Failed => 'danger',
        };
    }
}
