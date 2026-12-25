<?php

namespace Modules\Research\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum DossierStatus: string implements HasColor, HasLabel
{
    use LabelFromValue;

    case Running = 'running';
    case Completed = 'completed';
    /** Finished, but without a website that could be read. */
    case Limited = 'limited';
    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::Running => 'info',
            self::Completed => 'success',
            self::Limited => 'warning',
            self::Failed => 'danger',
        };
    }
}
