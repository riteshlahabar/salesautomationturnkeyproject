<?php

namespace Modules\Proposal\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum ProposalState: string implements HasColor, HasLabel
{
    use LabelFromValue;

    case BeingWritten = 'being_written';
    case WritingFailed = 'writing_failed';
    case WaitingForApproval = 'waiting_for_approval';
    case SentBack = 'sent_back';
    case OutOfDate = 'out_of_date';
    case Sending = 'sending';
    case SendingFailed = 'sending_failed';
    case Sent = 'sent';
    case Replaced = 'replaced';

    public function getColor(): string
    {
        return match ($this) {
            self::BeingWritten, self::Sending => 'info',
            self::WaitingForApproval, self::OutOfDate => 'warning',
            self::WritingFailed, self::SendingFailed, self::SentBack => 'danger',
            self::Sent => 'success',
            self::Replaced => 'gray',
        };
    }

    /** The page looks again by itself while the queue is working. */
    public function isRunning(): bool
    {
        return $this === self::BeingWritten || $this === self::Sending;
    }

    public function isBeforeSending(): bool
    {
        return in_array($this, [self::WaitingForApproval, self::SentBack, self::OutOfDate], true);
    }
}
