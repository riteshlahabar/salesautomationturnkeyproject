<?php

namespace Modules\IntentScore\Enums;

/** The levels of the portal, in its own words. */
enum IntentLevel: string
{
    case Low = 'LOW';
    case Engaged = 'ENGAGED';
    case Interested = 'INTERESTED';
    case High = 'HIGH INTENT';
}
