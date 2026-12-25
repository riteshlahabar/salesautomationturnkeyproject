<?php

namespace Modules\Dashboard\Support;

final class Duration
{
    /** 3725 => "1 h 2 min", 95 => "1 min 35 s" */
    public static function format(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);

        return match (true) {
            $seconds < 60 => "{$seconds} s",
            $seconds < 3600 => "{$minutes} min ".($seconds % 60).' s',
            default => intdiv($minutes, 60).' h '.($minutes % 60).' min',
        };
    }
}
