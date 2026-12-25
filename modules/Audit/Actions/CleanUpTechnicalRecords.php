<?php

namespace Modules\Audit\Actions;

use Carbon\CarbonInterface;
use Modules\Audit\Contracts\TechnicalRecords;
use Modules\Audit\Exceptions\WrongRetentionPeriod;
use Modules\Audit\Services\AuditRecorder;
use Modules\Audit\Services\RetentionPeriods;

/**
 * Deletes technical records that are older than their period. A kind without a period is kept for ever.
 */
class CleanUpTechnicalRecords
{
    /** @param  iterable<TechnicalRecords>  $kinds */
    public function __construct(
        private readonly RetentionPeriods $periods,
        private readonly AuditRecorder $audit,
        private readonly iterable $kinds,
    ) {}

    /**
     * @param  bool  $dryRun  Only count
     * @return array<string, int> Number by kind of record
     *
     * @throws WrongRetentionPeriod before anything is deleted
     */
    public function handle(bool $dryRun): array
    {
        $days = $this->periods->days();
        $counts = [];

        try {
            foreach ($this->kinds as $kind) {
                if (! isset($days[$kind->name()])) {
                    continue;
                }

                $time = now()->subDays($days[$kind->name()]);
                $counts[$kind->name()] = 0;

                if ($dryRun) {
                    $counts[$kind->name()] = $kind->countBefore($time);
                } else {
                    $this->delete($kind, $time, $counts[$kind->name()]);
                }
            }
        } finally {
            // Also after an error half way: what is gone must be in the log.
            if (! $dryRun && array_sum($counts) > 0) {
                $this->audit->cleanUp($counts);
            }
        }

        return $counts;
    }

    private function delete(TechnicalRecords $kind, CarbonInterface $time, int &$count): void
    {
        $limit = config('retention.batch_size');

        do {
            $deleted = $kind->deleteBefore($time, $limit);
            $count += $deleted;
        } while ($deleted >= $limit);
    }
}
