<?php

namespace Modules\Ai\Enums;

enum AiCallStatus: string
{
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    /** No answer came back, but Claude may have charged for it. The full amount set aside stays counted. */
    case Unknown = 'unknown';
    case Refused = 'refused';
    case CutOff = 'cut_off';
    case Invalid = 'invalid';
}
