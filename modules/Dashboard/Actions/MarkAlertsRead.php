<?php

namespace Modules\Dashboard\Actions;

use Modules\Access\Models\User;
use Modules\Dashboard\Repositories\AlertRepository;

/** Only for the user who read them. */
class MarkAlertsRead
{
    public function __construct(private readonly AlertRepository $alerts) {}

    public function one(User $user, int $alertId): void
    {
        $this->alerts->markRead($alertId, $user->id);
    }

    public function allUpTo(User $user, int $newestSeenId): void
    {
        $this->alerts->markAllRead($newestSeenId, $user->id);
    }
}
