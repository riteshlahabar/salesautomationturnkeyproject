<?php

namespace Modules\Demo\Policies;

use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;

class DemoVersionPolicy extends MenuPolicy
{
    protected function menu(): Menu
    {
        return Menu::Demos;
    }
}
