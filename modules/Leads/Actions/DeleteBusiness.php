<?php

namespace Modules\Leads\Actions;

use Illuminate\Database\QueryException;
use Modules\Leads\Contracts\BusinessUsage;
use Modules\Leads\Exceptions\BusinessInUse;
use Modules\Leads\Models\Business;
use Modules\Leads\Services\BusinessWriteLock;

class DeleteBusiness
{
    /** PostgreSQL: foreign key violation, restrict violation. */
    private const array IN_USE_STATES = ['23503', '23001'];

    /**
     * @param  iterable<BusinessUsage>  $usages  registered by other modules
     */
    public function __construct(
        private readonly BusinessWriteLock $lock,
        private readonly iterable $usages,
    ) {}

    /**
     * @throws BusinessInUse
     */
    public function handle(Business $business): void
    {
        try {
            $this->lock->run(function () use ($business): void {
                $this->refuseWhenUsed($business->id);
                $business->delete();
            });
        } catch (QueryException $error) {
            throw in_array((string) $error->getCode(), self::IN_USE_STATES, true)
                ? new BusinessInUse(previous: $error)
                : $error;
        }
    }

    private function refuseWhenUsed(int $businessId): void
    {
        $usedIn = [];

        foreach ($this->usages as $usage) {
            $usedIn[] = $usage->usedIn($businessId);
        }

        $usedIn = array_values(array_filter($usedIn, filled(...)));

        if ($usedIn !== []) {
            throw new BusinessInUse($usedIn);
        }
    }
}
