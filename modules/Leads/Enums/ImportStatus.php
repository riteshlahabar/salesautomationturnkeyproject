<?php

namespace Modules\Leads\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum ImportStatus: string implements HasColor, HasLabel
{
    use LabelFromValue;

    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::Processing => 'info',
            self::Completed => 'success',
            self::Failed => 'danger',
        };
    }
}
