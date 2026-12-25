<?php

namespace Modules\Access\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Modules\Access\Models\Role;
use Modules\Access\Models\User;
use Modules\Access\Support\Privileges;
use Modules\Shared\Repositories\TextLookup;

class RoleRepository
{
    public function __construct(
        private readonly Privileges $privileges,
        private readonly TextLookup $lookup,
    ) {}

    public function superAdministrator(): ?Role
    {
        return Role::query()->where('is_super', true)->first();
    }

    /** Makes changes to Super Administrators wait for each other. */
    public function lockSuperAdministrator(): void
    {
        Role::query()->where('is_super', true)->lockForUpdate()->get();
    }

    public function find(int $id): ?Role
    {
        return Role::query()->find($id);
    }

    public function findByName(string $name): ?Role
    {
        return $this->lookup->find(Role::class, 'name', $name);
    }

    /**
     * Roles this person may give: switched on and not stronger than their own.
     *
     * @param  int|null  $currentId  the role the user has now, kept even when it is switched off
     * @return Collection<int, Role>
     */
    public function assignableBy(User $actor, ?int $currentId = null): Collection
    {
        return Role::query()
            ->orderBy('name')
            ->get()
            ->filter(fn (Role $role): bool => ($role->is_active || $role->getKey() === $currentId) && $this->privileges->covers($actor, $role));
    }
}
