<?php

namespace Modules\Demo\Enums;

enum DemoStatus: string
{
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
}
