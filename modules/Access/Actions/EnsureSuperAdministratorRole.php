<?php

namespace Modules\Access\Actions;

use Modules\Access\Models\Role;
use Modules\Access\Repositories\RoleRepository;

class EnsureSuperAdministratorRole
{
    public function __construct(private readonly RoleRepository $roles) {}

    public function handle(): Role
    {
        $role = $this->roles->superAdministrator();

        if ($role === null) {
            $role = new Role(['name' => Role::SUPER_ADMINISTRATOR]);
            $role->setAttribute('is_super', true);
            $role->save();
        }

        return $role;
    }
}
