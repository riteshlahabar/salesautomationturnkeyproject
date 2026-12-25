<?php

namespace Modules\Access\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Access\Menus\Menu;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Access\Support\RoleProtection;

class SaveRole
{
    public function __construct(private readonly RoleProtection $protection) {}

    /**
     * @param  array{name: string, menus: list<string>, is_active?: bool}  $data
     */
    public function handle(User $actor, ?Role $role, array $data): Role
    {
        if ($role !== null) {
            $this->protection->requireChangeable($actor, $role);
        }

        $role ??= new Role;
        $role->fill([...Arr::only($data, ['name', 'is_active']), 'menus' => Menu::clean($data['menus'])]);

        $this->protection->requireGrantable($actor, $role);
        $this->protection->requireNotOwnWhenOff($actor, $role, $role->is_active);

        DB::transaction(fn (): bool => $role->save());

        return $role;
    }
}
