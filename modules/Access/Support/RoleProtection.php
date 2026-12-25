<?php

namespace Modules\Access\Support;

use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Shared\Exceptions\ActionRefused;

/**
 * Rules that every change to a role must pass.
 */
class RoleProtection
{
    public function __construct(private readonly Privileges $privileges) {}

    public function requireChangeable(User $actor, Role $role): void
    {
        if ($role->is_super) {
            throw new ActionRefused('The Super Administrator role cannot be changed, switched off or deleted.');
        }

        $this->privileges->require($actor, $role);
    }

    public function requireGrantable(User $actor, Role $role): void
    {
        if (! $this->privileges->coversMenus($actor, $role->menus)) {
            throw new ActionRefused('You can only allow menus that you can use yourself.');
        }
    }

    /** Switching off your own role would lock you out, the same as switching off your account. */
    public function requireNotOwnWhenOff(User $actor, Role $role, bool $active): void
    {
        if (! $active && $role->is($actor->role)) {
            throw new ActionRefused('You cannot switch off your own role.');
        }
    }
}
