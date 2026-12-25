<?php

namespace Modules\Access\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Modules\Access\Models\User;

class UserRepository
{
    public function hasActiveSuperAdministrator(): bool
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('role', fn (Builder $role): Builder => $role->where('is_super', true))
            ->exists();
    }
}
