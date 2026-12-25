<?php

namespace Modules\Access\Actions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Access\Models\User;
use Modules\Access\Repositories\RoleRepository;
use Modules\Access\Support\Privileges;
use Modules\Access\Support\SuperAdministratorGuard;
use Modules\Shared\Exceptions\ActionRefused;
use SensitiveParameter;

class SaveUser
{
    public function __construct(
        private readonly SuperAdministratorGuard $guard,
        private readonly Privileges $privileges,
        private readonly RoleRepository $roles,
    ) {}

    /**
     * @param  array{name: string, email: string, role_id: int|string, is_active?: bool, password?: string|null}  $data
     */
    public function handle(User $actor, ?User $user, #[SensitiveParameter] array $data): User
    {
        return $this->guard->run(function () use ($actor, $user, $data): User {
            $role = $this->roles->find((int) $data['role_id']) ?? throw new ActionRefused('This role no longer exists.');
            $this->privileges->require($actor, $role);

            if ($user !== null) {
                $this->privileges->require($actor, $user->role);
            }

            $user ??= new User;
            $user->fill(Arr::only($data, ['name', 'email', 'is_active']));

            if ($user->is($actor) && ! $user->is_active) {
                throw new ActionRefused('You cannot switch off your own account.');
            }

            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            } elseif (! $user->exists) {
                $user->password = $this->unusablePassword();
            }

            $user->role()->associate($role)->save();

            return $user;
        });
    }

    /**
     * For imported users: a long random password that nobody sees, so they cannot sign in until
     * an administrator sets one. Its length makes a slow hash unnecessary.
     */
    private function unusablePassword(): string
    {
        return Hash::make(Str::random(64), ['rounds' => 4]);
    }
}
