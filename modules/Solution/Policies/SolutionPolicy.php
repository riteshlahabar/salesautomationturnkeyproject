<?php

namespace Modules\Solution\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;

/**
 * "create" is designing again after a failure, which costs money. Prices and cost settings are left to PriceRights.
 */
class SolutionPolicy extends MenuPolicy
{
    protected function menu(): Menu
    {
        return Menu::Solutions;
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
