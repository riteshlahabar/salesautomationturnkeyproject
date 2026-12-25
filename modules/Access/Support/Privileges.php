<?php

namespace Modules\Access\Support;

use Modules\Access\Menus\Menu;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Shared\Exceptions\ActionRefused;

/**
 * Nobody can give, change or take over more rights than they have themselves.
 */
class Privileges
{
    public function covers(User $actor, Role $role): bool
    {
        if ($actor->role->is_super) {
            return true;
        }

        return ! $role->is_super && $this->coversMenus($actor, $role->menus);
    }

    /**
     * @param  array<array-key, mixed>  $menus
     */
    public function coversMenus(User $actor, array $menus): bool
    {
        foreach ($menus as $value) {
            $menu = is_string($value) ? Menu::tryFrom($value) : null;

            if ($menu === null || ! $actor->canUseMenu($menu)) {
                return false;
            }
        }

        return true;
    }

    public function require(User $actor, Role $role): void
    {
        if (! $this->covers($actor, $role)) {
            throw new ActionRefused("The role \"{$role->name}\" has more rights than you have.");
        }
    }
}
