<?php

namespace Modules\Catalogue\Policies;

use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;

class MinimumPricePolicy extends MenuPolicy
{
    protected function menu(): Menu
    {
        return Menu::MinimumPrices;
    }
}
