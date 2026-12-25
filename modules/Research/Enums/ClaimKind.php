<?php

namespace Modules\Research\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum ClaimKind: string implements HasColor, HasLabel
{
    use LabelFromValue;

    /** Seen on a page that we fetched ourselves. Only our own code gives this kind, never the AI. */
    case VerifiedFact = 'verified_fact';
    /** Drawn from other claims or from the uploaded details. */
    case Inference = 'inference';
    /** Not supported by anything we have. */
    case Assumption = 'assumption';

    public function getColor(): string
    {
        return match ($this) {
            self::VerifiedFact => 'success',
            self::Inference => 'info',
            self::Assumption => 'warning',
        };
    }
}
