<?php

namespace Modules\Solution\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum RiskKind: string implements HasLabel
{
    use LabelFromValue;

    case Dependency = 'dependency';
    case Risk = 'risk';
}
