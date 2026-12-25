<?php

namespace Modules\Leads\Policies;

use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;

class BusinessPolicy extends MenuPolicy
{
    protected function menu(): Menu
    {
        return Menu::Businesses;
    }
}
