<?php

namespace Modules\Audit\Enums;

use Filament\Support\Contracts\HasLabel;

enum AuditAction: string implements HasLabel
{
    case Login = 'login';
    case Logout = 'logout';
    case FailedLogin = 'failed_login';
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case SwitchedOn = 'switched_on';
    case SwitchedOff = 'switched_off';
    case PriceChanged = 'price_changed';
    case Imported = 'imported';
    case ResearchStarted = 'research_started';
    case DemoStarted = 'demo_started';
    case MadeByAi = 'made_by_ai';
    case CleanedUp = 'cleaned_up';
    case Approved = 'approved';
    case SentBack = 'sent_back';
    case SendingStarted = 'sending_started';
    case ResultRecorded = 'result_recorded';

    public function getLabel(): string
    {
        return $this === self::MadeByAi ? 'Made by AI' : ucfirst(str_replace('_', ' ', $this->value));
    }
}
