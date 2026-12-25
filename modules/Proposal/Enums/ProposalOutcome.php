<?php

namespace Modules\Proposal\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum ProposalOutcome: string implements HasColor, HasLabel
{
    use LabelFromValue;

    case Won = 'won';
    case Lost = 'lost';

    public function getColor(): string
    {
        return match ($this) {
            self::Won => 'success',
            self::Lost => 'danger',
        };
    }
}
