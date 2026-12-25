<?php

namespace Modules\Solution\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum FlagKind: string implements HasLabel
{
    use LabelFromValue;

    case EmptyCatalogue = 'empty_catalogue';
    /** The AI named something that is not in the catalogue or is switched off. */
    case RefusedId = 'refused_id';
    case Readiness = 'readiness';
    case NoService = 'no_service';
    case UnsupportedIntegration = 'unsupported_integration';
    case UnrealisticFeature = 'unrealistic_feature';
    case WeakEvidence = 'weak_evidence';
    case Hours = 'hours';
    case LeftOut = 'left_out';
}
