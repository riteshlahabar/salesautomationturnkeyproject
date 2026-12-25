<?php

namespace Modules\Solution\Enums;

enum RiskKind: string
{
    case Dependency = 'dependency';
    case Risk = 'risk';
}
