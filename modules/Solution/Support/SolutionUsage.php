<?php

namespace Modules\Solution\Support;

use Modules\Leads\Contracts\BusinessUsage;
use Modules\Solution\Repositories\SolutionRepository;

class SolutionUsage implements BusinessUsage
{
    public function __construct(private readonly SolutionRepository $solutions) {}

    public function usedIn(int $businessId): ?string
    {
        $count = $this->solutions->countForBusiness($businessId);

        return match ($count) {
            0 => null,
            1 => '1 solution',
            default => "{$count} solutions",
        };
    }
}
