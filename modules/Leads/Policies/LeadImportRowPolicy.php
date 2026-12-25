<?php

namespace Modules\Leads\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;

/**
 * "update" is deciding a row that waits for review.
 */
class LeadImportRowPolicy extends BusinessPolicy
{
    public function create(HasMenus $user): bool
    {
        return false;
    }

    public function delete(HasMenus $user, Model $record): bool
    {
        return false;
    }
}
