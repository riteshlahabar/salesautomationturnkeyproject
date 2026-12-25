<?php

namespace Modules\Ai\Repositories;

use Modules\Ai\Models\AiMonthlySpend;

class MonthlySpendRepository
{
    /** One UPDATE checks and adds together; the database makes parallel jobs wait for each other. */
    public function addWithinLimit(string $month, int $amount, int $limit): bool
    {
        AiMonthlySpend::query()->insertOrIgnore([
            'month' => $month,
            'spent_nano_usd' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return AiMonthlySpend::query()
            ->where('month', $month)
            ->where('spent_nano_usd', '<=', $limit - $amount)
            ->increment('spent_nano_usd', $amount) === 1;
    }

    public function correct(string $month, int $difference): void
    {
        AiMonthlySpend::query()->where('month', $month)->increment('spent_nano_usd', $difference);
    }
}
