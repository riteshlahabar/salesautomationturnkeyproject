<?php

namespace Modules\Dashboard\Services;

use Illuminate\Contracts\Auth\Factory as Auth;
use Modules\Access\Models\User;
use Modules\Dashboard\Enums\Area;

/** Nobody learns from the dashboard what their role hides elsewhere: every number and link asks here first. */
class DashboardAccess
{
    public function __construct(private readonly Auth $auth) {}

    public function allows(Area $area): bool
    {
        $user = $this->auth->guard()->user();

        if (! $user instanceof User) {
            return false;
        }

        $menu = $area->menu();

        return $menu === null
            ? $user->canSignIn() && $user->role->is_super
            : $user->canUseMenu($menu);
    }
}
