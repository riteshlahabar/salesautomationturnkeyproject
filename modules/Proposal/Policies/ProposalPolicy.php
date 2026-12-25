<?php

namespace Modules\Proposal\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;
use Modules\Access\Menus\Menu;
use Modules\Access\Menus\MenuPolicy;

/** For a proposal and its versions. "update" is changing texts or making a new version. */
class ProposalPolicy extends MenuPolicy
{
    protected function menu(): Menu
    {
        return Menu::Proposals;
    }

    /** Approving, sending back and sending again. */
    public function approve(HasMenus $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    /** Won or lost. */
    public function recordResult(HasMenus $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(HasMenus $user): bool
    {
        return false;
    }

    public function delete(HasMenus $user, Model $record): bool
    {
        return false;
    }
}
