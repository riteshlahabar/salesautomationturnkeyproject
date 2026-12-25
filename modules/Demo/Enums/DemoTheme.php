<?php

namespace Modules\Demo\Enums;

/** The colours a demo can have. White text is easy to read on every one of them. */
enum DemoTheme: string
{
    case Blue = 'blue';
    case Teal = 'teal';
    case Green = 'green';
    case Orange = 'orange';
    case Maroon = 'maroon';
    case Purple = 'purple';
    case Brown = 'brown';
    case Slate = 'slate';

    public function colour(): string
    {
        return match ($this) {
            self::Blue => '#1d4ed8',
            self::Teal => '#0f766e',
            self::Green => '#166534',
            self::Orange => '#b45309',
            self::Maroon => '#9f1239',
            self::Purple => '#6d28d9',
            self::Brown => '#78350f',
            self::Slate => '#334155',
        };
    }
}
