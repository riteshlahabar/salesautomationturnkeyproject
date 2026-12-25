<?php

namespace Modules\Solution\Data;

use Modules\Solution\Enums\Role;

/** What the work costs us, in paise. Internal. */
final readonly class WorkCost
{
    /**
     * @param  array<string, int>  $hours  By role
     * @param  array<string, int>  $rolesPaise  By role
     */
    public function __construct(
        public array $hours,
        public array $rolesPaise,
        public int $serverPaise,
        public int $thirdPartyPaise,
    ) {}

    public function total(): int
    {
        return array_sum($this->rolesPaise) + $this->serverPaise + $this->thirdPartyPaise;
    }

    /** @return array{roles: list<array{role: string, hours: int, cost_paise: int}>, server_paise: int, third_party_paise: int} */
    public function toArray(): array
    {
        return [
            'roles' => array_map(fn (Role $role): array => [
                'role' => $role->value,
                'hours' => $this->hours[$role->value],
                'cost_paise' => $this->rolesPaise[$role->value],
            ], Role::cases()),
            'server_paise' => $this->serverPaise,
            'third_party_paise' => $this->thirdPartyPaise,
        ];
    }
}
