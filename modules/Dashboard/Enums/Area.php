<?php

namespace Modules\Dashboard\Enums;

use Modules\Access\Menus\Menu;

/** A part of the app whose numbers the dashboard shows. The value is the name of its menu. */
enum Area: string
{
    case Businesses = 'businesses';
    case Research = 'research';
    case Solutions = 'solutions';
    case Demos = 'demos';
    case Proposals = 'proposals';
    case AiSpending = 'ai_spending';

    /** Null while the module has no menu: then only the Super Administrator sees the numbers. */
    public function menu(): ?Menu
    {
        return Menu::tryFrom($this->value);
    }
}
