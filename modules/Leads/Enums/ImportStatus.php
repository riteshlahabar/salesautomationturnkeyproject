<?php

namespace Modules\Leads\Enums;

enum ImportStatus: string
{
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
}
