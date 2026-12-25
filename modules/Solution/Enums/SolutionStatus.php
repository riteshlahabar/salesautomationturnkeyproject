<?php

namespace Modules\Solution\Enums;

enum SolutionStatus: string
{
    case Designing = 'designing';
    /** The design is saved, but a person must decide something before there is a price. */
    case NeedsPerson = 'needs_person';
    case Ready = 'ready';
    case Failed = 'failed';
}
