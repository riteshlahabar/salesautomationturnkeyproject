<?php

namespace Modules\Solution\Services;

use Modules\Access\Models\User;
use Modules\Shared\Exceptions\ActionRefused;

/** Only an active Super Administrator can change a price or the cost settings. */
class PriceRights
{
    /** Also decides who sees cost, margin, minimum price and the price history. */
    public function allows(User $user): bool
    {
        return $user->canSignIn() && $user->role->is_super;
    }

    public function require(User $user): void
    {
        if (! $this->allows($user)) {
            throw new ActionRefused('Only a Super Administrator can change prices and cost settings.');
        }
    }
}
