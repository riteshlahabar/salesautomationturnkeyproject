<?php

namespace Modules\Access\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Modules\Access\Repositories\RoleRepository;
use Modules\Access\Repositories\UserRepository;
use Modules\Shared\Exceptions\ActionRefused;

/**
 * Undoes any change that would leave no active Super Administrator.
 */
class SuperAdministratorGuard
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly UserRepository $users,
    ) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    public function run(Closure $change): mixed
    {
        return DB::transaction(function () use ($change): mixed {
            $this->roles->lockSuperAdministrator();
            $hadOne = $this->users->hasActiveSuperAdministrator();
            $result = $change();

            if ($hadOne && ! $this->users->hasActiveSuperAdministrator()) {
                throw new ActionRefused('At least one active Super Administrator must remain.');
            }

            return $result;
        });
    }
}
