<?php

namespace Modules\Access\Actions;

use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Access\Support\RoleProtection;
use Modules\Shared\Actions\DeleteRecord;

class DeleteRole
{
    public function __construct(
        private readonly RoleProtection $protection,
        private readonly DeleteRecord $deleteRecord,
    ) {}

    /** The database refuses to delete a role that still has users. */
    public function handle(User $actor, Role $role): void
    {
        $this->protection->requireChangeable($actor, $role);
        $this->deleteRecord->handle($role, 'Users have this role, so it cannot be deleted. Switch it off instead.');
    }
}
