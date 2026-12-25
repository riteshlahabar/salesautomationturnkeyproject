<?php

namespace Modules\Research\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum DossierSection: string implements HasLabel
{
    use LabelFromValue;

    case Overview = 'overview';
    case DigitalPresence = 'digital_presence';
    case Workflows = 'workflows';
    case Competitors = 'competitors';
}
