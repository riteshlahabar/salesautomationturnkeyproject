<?php

namespace Modules\Research\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;

/**
 * "create" is starting or continuing research, which costs money. A dossier itself is read only.
 */
class ResearchDossierPolicy extends MenuPolicy
{
    protected function menu(): Menu
    {
        return Menu::Research;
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
