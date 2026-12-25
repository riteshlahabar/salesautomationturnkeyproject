<?php

namespace Modules\Solution\Services;

use Modules\Access\Models\User;
use Modules\Shared\Exceptions\ActionRefused;

/** Only an active Super Administrator can change a price or the cost settings. */
class PriceRights
{
    public function require(User $user): void
    {
        if (! $user->canSignIn() || ! $user->role->is_super) {
            throw new ActionRefused('Only a Super Administrator can change prices and cost settings.');
        }
    }
}
