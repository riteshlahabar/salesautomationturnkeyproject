<?php

namespace Modules\Access\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Access\Support\Privileges;

class RolePolicy extends MenuPolicy
{
    public function __construct(private readonly Privileges $privileges) {}

    protected function menu(): Menu
    {
        return Menu::Roles;
    }

    /**
     * @param  User  $user
     * @param  Role  $record
     */
    public function update(HasMenus $user, Model $record): bool
    {
        return parent::update($user, $record) && ! $record->is_super && $this->privileges->covers($user, $record);
    }

    /**
     * @param  User  $user
     * @param  Role  $record
     */
    public function delete(HasMenus $user, Model $record): bool
    {
        return $this->update($user, $record);
    }
}
