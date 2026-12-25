<?php

namespace Modules\Ai\Repositories;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Modules\Ai\Enums\AiCallStatus;
use Modules\Ai\Models\AiUsage;
use Modules\Audit\Contracts\TechnicalRecords;

/**
 * Only runs without a usable answer. A run that succeeded says which model and prompt made a version, so it stays.
 * The amount spent in each month has its own table and does not change.
 */
class OldAiRuns implements TechnicalRecords
{
    public function name(): string
    {
        return 'ai_runs';
    }

    public function countBefore(CarbonInterface $time): int
    {
        return $this->before($time)->count();
    }

    public function deleteBefore(CarbonInterface $time, int $limit): int
    {
        $ids = $this->before($time)->orderBy('id')->limit($limit)->pluck('id');

        return $this->before($time)->whereIn('id', $ids)->delete();
    }

    /** The plain query, because the model refuses every delete. */
    private function before(CarbonInterface $time): Builder
    {
        return AiUsage::query()->toBase()
            ->where('status', '!=', AiCallStatus::Succeeded->value)
            ->where('created_at', '<', $time);
    }
}
