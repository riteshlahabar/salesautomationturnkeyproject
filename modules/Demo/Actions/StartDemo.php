<?php

namespace Modules\Demo\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Jobs\BuildDemo;
use Modules\Demo\Models\Demo;

/** Puts the demo of a solution in the queue. Calling it twice never makes a second demo. */
class StartDemo
{
    /**
     * An unfinished or failed demo goes on where it stopped.
     *
     * @param  bool  $newRound  Make a finished or blocked demo again, from the solution as it is now; this is charged
     */
    public function handle(int $solutionId, bool $newRound = false): void
    {
        DB::transaction(function () use ($solutionId, $newRound): void {
            $demo = Demo::query()->where('solution_id', $solutionId)->lockForUpdate()->first();

            if ($newRound && $demo?->status->isFinished()) {
                $demo->update(['round' => $demo->round + 1, 'status' => DemoStatus::Running, 'spec' => null]);
            }

            if ($demo === null || ! $demo->status->isFinished()) {
                BuildDemo::dispatch($solutionId)->afterCommit();
            }
        });
    }
}
