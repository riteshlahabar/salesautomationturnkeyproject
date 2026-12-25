<?php

namespace Modules\Access\Actions;

use Modules\Access\Models\User;
use Modules\Access\Support\Privileges;
use Modules\Access\Support\SuperAdministratorGuard;
use Modules\Shared\Actions\SetActive;
use Modules\Shared\Exceptions\ActionRefused;

class SetUserActive
{
    public function __construct(
        private readonly SuperAdministratorGuard $guard,
        private readonly Privileges $privileges,
        private readonly SetActive $setActive,
    ) {}

    public function handle(User $actor, User $user, bool $active): void
    {
        $this->privileges->require($actor, $user->role);

        if (! $active && $user->is($actor)) {
            throw new ActionRefused('You cannot switch off your own account.');
        }

        $this->guard->run(fn () => $this->setActive->handle($user, $active));
    }
}
