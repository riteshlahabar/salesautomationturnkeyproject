<?php

namespace Modules\Solution\Enums;

enum CalculationKind: string
{
    case Calculated = 'calculated';
    /** The price was set by an administrator. */
    case Override = 'override';
}
