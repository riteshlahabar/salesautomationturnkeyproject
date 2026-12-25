<?php

namespace Modules\Demo\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Models\Demo;
use Modules\Demo\Repositories\DemoRepository;
use Modules\Shared\Exceptions\ActionRefused;

/** A person asks for a demo. An old page or a double click never pays for something nobody asked for. */
class RequestDemo
{
    public function __construct(
        private readonly DemoRepository $demos,
        private readonly StartDemo $startDemo,
        private readonly AuditRecorder $audit,
    ) {}

    /**
     * @param  bool  $newRound  True: make a finished or blocked demo again. False: continue a failed one
     *
     * @throws ActionRefused
     */
    public function handle(int $demoId, bool $newRound): void
    {
        DB::transaction(function () use ($demoId, $newRound): void {
            $demo = $this->demos->lock($demoId) ?? throw new ActionRefused('This demo does not exist any more.');
            $this->refuseWhenNotPossible($demo->status, $newRound);

            if (! $newRound) {
                // Now and not when the worker begins, so a second click is refused.
                $demo->update(['status' => DemoStatus::Running, 'failure_reason' => null]);
            }

            $this->startDemo->handle($demo->solution_id, $newRound);
            $this->audit->change(AuditAction::DemoStarted, $demo->business, new: [
                'solution' => $demo->solution?->title,
                'round' => $demo->refresh()->round,
            ]);
        });
    }

    private function refuseWhenNotPossible(DemoStatus $status, bool $newRound): void
    {
        $reason = match (true) {
            $status === DemoStatus::Running => 'The demo is already being made.',
            $newRound && ! $status->isFinished() => 'The last demo is not finished. Continue it instead.',
            ! $newRound && $status->isFinished() => 'The demo is already finished.',
            default => null,
        };

        if ($reason !== null) {
            throw new ActionRefused($reason);
        }
    }
}
