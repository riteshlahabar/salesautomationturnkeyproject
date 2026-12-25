<?php

namespace Modules\Research\Enums;

enum ClaimKind: string
{
    /** Seen on a page that we fetched ourselves. Only our own code gives this kind, never the AI. */
    case VerifiedFact = 'verified_fact';
    /** Drawn from other claims or from the uploaded details. */
    case Inference = 'inference';
    /** Not supported by anything we have. */
    case Assumption = 'assumption';
}
