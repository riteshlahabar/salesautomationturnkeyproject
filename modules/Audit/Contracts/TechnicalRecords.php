<?php

namespace Modules\Audit\Contracts;

use Carbon\CarbonInterface;

/**
 * Records that may be deleted after a while, because no business history needs them.
 * A module adds its own in its service provider:
 * $this->app->tag([OldAiRuns::class], TechnicalRecords::class);
 */
interface TechnicalRecords
{
    /** The key of its period in config/retention.php. */
    public function name(): string;

    public function countBefore(CarbonInterface $time): int;

    /** Deletes the oldest ones, at most $limit, and gives the number that is gone. */
    public function deleteBefore(CarbonInterface $time, int $limit): int;
}
