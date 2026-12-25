<?php

namespace Modules\Access\Menus;

use Illuminate\Database\Eloquent\Model;

/**
 * A user who is allowed a menu can do everything on it. Child policies narrow this.
 */
abstract class MenuPolicy
{
    abstract protected function menu(): Menu;

    public function viewAny(HasMenus $user): bool
    {
        return $user->canUseMenu($this->menu());
    }

    public function view(HasMenus $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(HasMenus $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(HasMenus $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(HasMenus $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(HasMenus $user): bool
    {
        return false;
    }
}
