<?php

namespace Modules\Audit\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;

class AuditLogPolicy extends MenuPolicy
{
    protected function menu(): Menu
    {
        return Menu::AuditLog;
    }

    public function create(HasMenus $user): bool
    {
        return false;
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
