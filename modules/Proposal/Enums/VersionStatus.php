<?php

namespace Modules\Proposal\Enums;

use Filament\Support\Contracts\HasLabel;

/** What is saved. ProposalState is what people see: it also knows about sending and newer solutions. */
enum VersionStatus: string implements HasLabel
{
    case Writing = 'writing';
    case Failed = 'failed';
    case Waiting = 'waiting';
    case SentBack = 'sent_back';
    case Approved = 'approved';

    public function getLabel(): string
    {
        return match ($this) {
            self::Writing => 'Being written',
            self::Failed => 'Writing failed',
            self::Waiting => 'Waiting for approval',
            self::SentBack => 'Sent back',
            self::Approved => 'Approved',
        };
    }
}
