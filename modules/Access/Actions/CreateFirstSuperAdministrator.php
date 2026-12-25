<?php

namespace Modules\Access\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Access\Models\User;
use Modules\Access\Repositories\RoleRepository;
use Modules\Access\Repositories\UserRepository;
use Modules\Shared\Exceptions\ActionRefused;
use SensitiveParameter;

/**
 * Used only from the server command line, before anybody can sign in.
 */
class CreateFirstSuperAdministrator
{
    public function __construct(
        private readonly EnsureSuperAdministratorRole $ensureRole,
        private readonly RoleRepository $roles,
        private readonly UserRepository $users,
    ) {}

    public function requireNone(): void
    {
        if ($this->users->hasActiveSuperAdministrator()) {
            throw new ActionRefused('An active Super Administrator already exists. Add more users in the admin panel.');
        }
    }

    public function handle(string $name, string $email, #[SensitiveParameter] string $password): User
    {
        return DB::transaction(function () use ($name, $email, $password): User {
            $role = $this->ensureRole->handle();
            $this->roles->lockSuperAdministrator();
            $this->requireNone();

            $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->role()->associate($role)->save();

            return $user;
        });
    }
}
