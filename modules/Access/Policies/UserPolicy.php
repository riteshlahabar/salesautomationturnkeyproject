<?php

namespace Modules\Access\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;
use Modules\Access\Models\User;
use Modules\Access\Support\Privileges;

/**
 * Editing a user includes setting a password, so it needs at least that user's rights.
 */
class UserPolicy extends MenuPolicy
{
    public function __construct(private readonly Privileges $privileges) {}

    protected function menu(): Menu
    {
        return Menu::Users;
    }

    /**
     * @param  User  $user
     * @param  User  $record
     */
    public function update(HasMenus $user, Model $record): bool
    {
        return parent::update($user, $record) && $this->privileges->covers($user, $record->role);
    }

    /**
     * @param  User  $user
     * @param  User  $record
     */
    public function delete(HasMenus $user, Model $record): bool
    {
        return $this->update($user, $record);
    }
}
