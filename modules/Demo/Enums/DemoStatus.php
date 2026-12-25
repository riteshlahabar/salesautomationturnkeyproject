<?php

namespace Modules\Demo\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Shared\Support\LabelFromValue;

enum DemoStatus: string implements HasColor, HasLabel
{
    use LabelFromValue;

    case Running = 'running';

    case Ready = 'ready';

    /** Critical findings are left after the last repair, so nothing of this round may be published. */
    case Blocked = 'blocked';

    /** Stopped on the way, for example by the AI limit. Starting again goes on where it stopped. */
    case Failed = 'failed';

    public function isFinished(): bool
    {
        return $this === self::Ready || $this === self::Blocked;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Running => 'info',
            self::Ready => 'success',
            self::Blocked => 'warning',
            self::Failed => 'danger',
        };
    }
}
