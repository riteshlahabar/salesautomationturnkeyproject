<?php

namespace Modules\Demo\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;

/**
 * "create" is making or continuing a demo, which costs money. A demo itself is read only.
 */
class DemoPolicy extends MenuPolicy
{
    protected function menu(): Menu
    {
        return Menu::Demos;
    }

    public function update(HasMenus $user, Model $record): bool
    {
        return false;
    }

    public function delete(HasMenus $user, Model $record): bool
    {
        return false;
    }
}
