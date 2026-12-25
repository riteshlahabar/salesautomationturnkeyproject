<?php

namespace Modules\Demo\Actions;

use Modules\Demo\Contracts\DemoSpecSource;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Data\Finding;
use Modules\Demo\Enums\DemoStatus;
use Modules\Demo\Events\DemoReady;
use Modules\Demo\Exceptions\UnusableSpec;
use Modules\Demo\Models\Demo;
use Modules\Demo\Repositories\DemoRepository;

/** Write, test, repair, test again. Every answer of the AI is saved at once, so a new try never pays for it again. */
class RunDemo
{
    public function __construct(
        private readonly DemoSpecSource $specs,
        private readonly DemoRepository $demos,
        private readonly GenerateDemo $generate,
        private readonly RepairDemo $repair,
        private readonly TestDemo $test,
    ) {}

    public function handle(int $solutionId): void
    {
        $demo = $this->demos->forSolution($solutionId) ?? $this->demos->create($this->spec($solutionId));

        if (! $demo->status->isFinished()) {
            $demo->update([
                'status' => DemoStatus::Running,
                'failure_reason' => null,
                'spec' => $demo->spec ?? get_object_vars($this->spec($solutionId)),
            ]);
            $demo->update(['status' => $this->work($demo)]);
        }

        // Also for a finished demo: a try that died just before this line would otherwise tell nobody.
        if ($demo->status === DemoStatus::Ready) {
            event(new DemoReady($solutionId));
        }
    }

    private function work(Demo $demo): DemoStatus
    {
        $version = $this->demos->latestOfRound($demo) ?? $this->generate->handle($demo);

        while (true) {
            $report = $this->test->handle($demo, $version);

            if ($report->isPublishable()) {
                return DemoStatus::Ready;
            }

            // Without a part, the defect is in our own page and the AI cannot repair it.
            $isRepairable = array_filter($report->critical(), fn (Finding $finding): bool => $finding->part === null) === [];

            if (! $isRepairable || $version->repair_attempt >= config('demo.max_repairs')) {
                return DemoStatus::Blocked;
            }

            $version = $this->repair->handle($demo, $version, $report);
        }
    }

    private function spec(int $solutionId): DemoSpec
    {
        $spec = $this->specs->forSolution($solutionId);

        return $spec->screens !== [] ? $spec : throw new UnusableSpec('The solution has no screens for a demo.');
    }
}
