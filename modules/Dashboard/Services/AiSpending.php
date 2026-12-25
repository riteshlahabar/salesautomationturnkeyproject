<?php

namespace Modules\Dashboard\Services;

use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Models\AiMonthlySpend;
use Modules\Ai\Services\AiSettings;
use Modules\Dashboard\Data\AiMonth;
use Modules\Dashboard\Enums\Area;
use Modules\Shared\Support\DisplayTime;

class AiSpending
{
    public function __construct(
        private readonly AiSettings $settings,
        private readonly DashboardAccess $access,
    ) {}

    /** Null when this user may not see it. */
    public function thisMonth(): ?AiMonth
    {
        if (! $this->access->allows(Area::AiSpending)) {
            return null;
        }

        $month = now(DisplayTime::TIMEZONE)->format('Y-m');

        return new AiMonth((int) AiMonthlySpend::query()->where('month', $month)->value('spent_nano_usd'), $this->limit());
    }

    private function limit(): ?int
    {
        try {
            return $this->settings->monthlyLimitNanoUsd();
        } catch (AiLimitReached) {
            return null;
        }
    }
}
