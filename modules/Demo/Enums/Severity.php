<?php

namespace Modules\Demo\Enums;

enum Severity: string
{
    /** Blocks publishing. */
    case Critical = 'critical';
    case Warning = 'warning';
}
