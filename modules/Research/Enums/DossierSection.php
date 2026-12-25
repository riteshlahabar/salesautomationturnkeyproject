<?php

namespace Modules\Research\Enums;

enum DossierSection: string
{
    case Overview = 'overview';
    case DigitalPresence = 'digital_presence';
    case Workflows = 'workflows';
    case Competitors = 'competitors';
}
