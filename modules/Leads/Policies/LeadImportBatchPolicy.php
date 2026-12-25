<?php

namespace Modules\Leads\Policies;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Menus\HasMenus;

/**
 * "create" is uploading a file. An upload is history, so it cannot be changed or deleted.
 */
class LeadImportBatchPolicy extends BusinessPolicy
{
    public function update(HasMenus $user, Model $record): bool
    {
        return false;
    }

    public function delete(HasMenus $user, Model $record): bool
    {
        return false;
    }
}
