<?php

namespace Modules\Access\Menus;

interface HasMenus
{
    public function canUseMenu(Menu $menu): bool;
}
