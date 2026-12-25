<?php

namespace Modules\Access\Actions;

use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Access\Support\RoleProtection;
use Modules\Shared\Actions\SetActive;

class SetRoleActive
{
    public function __construct(
        private readonly RoleProtection $protection,
        private readonly SetActive $setActive,
    ) {}

    public function handle(User $actor, Role $role, bool $active): void
    {
        $this->protection->requireChangeable($actor, $role);
        $this->protection->requireNotOwnWhenOff($actor, $role, $active);
        $this->setActive->handle($role, $active);
    }
}
