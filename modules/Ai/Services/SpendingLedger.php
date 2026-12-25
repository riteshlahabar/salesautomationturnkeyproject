<?php

namespace Modules\Ai\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Ai\Data\AiRequest;
use Modules\Ai\Data\AiTask;
use Modules\Ai\Enums\AiCallStatus;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Models\AiUsage;
use Modules\Ai\Repositories\MonthlySpendRepository;

/**
 * Sets the highest possible cost aside before a call and corrects it afterwards,
 * so jobs running at the same time can never go over the limit together.
 */
class SpendingLedger
{
    public function __construct(
        private readonly AiSettings $settings,
        private readonly MonthlySpendRepository $months,
    ) {}

    public function reserve(AiRequest $request, AiTask $task, int $highestCost): AiUsage
    {
        $limit = $this->settings->monthlyLimitNanoUsd();
        $month = now('Asia/Kolkata')->format('Y-m');

        return DB::transaction(function () use ($request, $task, $highestCost, $limit, $month): AiUsage {
            if (! $this->months->addWithinLimit($month, $highestCost, $limit)) {
                throw new AiLimitReached("The AI limit for {$month} is reached. No call was made.");
            }

            return AiUsage::create([
                'month' => $month,
                'task' => $request->task,
                'provider' => 'anthropic',
                'model' => $task->model,
                'prompt_version' => $request->promptVersion,
                'status' => AiCallStatus::Running,
                'cost_nano_usd' => $highestCost,
                'business_id' => $request->businessId,
            ]);
        });
    }

    /** @param  int|null  $cost  Null keeps the full amount set aside, because the real cost is not known */
    public function settle(
        AiUsage $usage,
        AiCallStatus $status,
        ?int $cost,
        int $durationMs,
        int $retries,
        ?int $inputTokens = null,
        ?int $outputTokens = null,
        ?string $error = null,
    ): void {
        $reserved = $usage->cost_nano_usd;

        DB::transaction(function () use ($usage, $status, $cost, $reserved, $durationMs, $retries, $inputTokens, $outputTokens, $error): void {
            $usage->update([
                'status' => $status,
                'cost_nano_usd' => $cost ?? $reserved,
                'duration_ms' => $durationMs,
                'retries' => $retries,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'error' => $error === null ? null : Str::limit($error, 250),
            ]);
            $this->months->correct($usage->month, ($cost ?? $reserved) - $reserved);
        });
    }
}
