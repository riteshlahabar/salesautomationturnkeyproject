<?php

namespace Modules\Access\Actions;

use Modules\Access\Models\User;
use Modules\Access\Support\Privileges;
use Modules\Access\Support\SuperAdministratorGuard;
use Modules\Shared\Actions\DeleteRecord;
use Modules\Shared\Exceptions\ActionRefused;

class DeleteUser
{
    public function __construct(
        private readonly SuperAdministratorGuard $guard,
        private readonly Privileges $privileges,
        private readonly DeleteRecord $deleteRecord,
    ) {}

    public function handle(User $actor, User $user): void
    {
        $this->privileges->require($actor, $user->role);

        if ($user->is($actor)) {
            throw new ActionRefused('You cannot delete your own account.');
        }

        $this->guard->run(fn () => $this->deleteRecord->handle($user));
    }
}
