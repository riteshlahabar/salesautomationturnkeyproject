<?php

namespace Modules\Demo\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum Severity: string implements HasColor, HasLabel
{
    use LabelFromValue;

    /** Blocks publishing. */
    case Critical = 'critical';

    case Warning = 'warning';

    public function getColor(): string
    {
        return $this === self::Critical ? 'danger' : 'warning';
    }
}
