<?php

namespace Modules\Research\Enums;

enum DossierStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    /** Finished, but without a website that could be read. */
    case Limited = 'limited';
    case Failed = 'failed';
}
