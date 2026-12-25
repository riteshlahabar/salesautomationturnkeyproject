<?php

namespace Modules\Demo\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Demo\Data\DemoReport;
use Modules\Demo\Data\Finding;
use Modules\Demo\Design\Design;
use Modules\Demo\Design\DesignChooser;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Rendering\DemoRenderer;
use Modules\Demo\Services\DemoChecker;
use Modules\Demo\Services\DemoFiles;
use Modules\Leads\Actions\ReportBusinessStep;
use Modules\Leads\Enums\BusinessStatus;

/** Makes the file of a version when it has none yet, tests it and keeps the result. */
class TestDemo
{
    public function __construct(
        private readonly DesignChooser $designs,
        private readonly DemoRenderer $renderer,
        private readonly DemoFiles $files,
        private readonly DemoChecker $checker,
        private readonly ReportBusinessStep $step,
    ) {}

    public function handle(Demo $demo, DemoVersion $version): DemoReport
    {
        if ($version->file_path === null) {
            $this->files->save($version, $this->renderer->render($demo->business->business_name, $version->content, $this->design($demo, $version)));
        }

        $report = $this->checker->check($this->files->read($version), $demo->demoSpec(), $demo->business->business_name);

        // A try that goes on after a crash tests again to know the findings, but keeps the first result.
        if ($version->is_publishable === null) {
            DB::transaction(function () use ($demo, $version, $report): void {
                $version->tests()->create([
                    'checker_version' => DemoChecker::VERSION,
                    'critical_count' => count($report->critical()),
                    'warning_count' => count($report->warnings()),
                    'findings' => array_map(fn (Finding $finding): array => $finding->toArray(), $report->findings),
                    'is_publishable' => $report->isPublishable(),
                ]);
                $version->update(['is_publishable' => $report->isPublishable()]);

                if ($report->isPublishable()) {
                    $this->step->handle($demo->business_id, BusinessStatus::DemoReady);
                }
            });
        }

        return $report;
    }

    /** A version from before looks were chosen, that never got its file, gets one now. */
    private function design(Demo $demo, DemoVersion $version): Design
    {
        if ($version->design === null) {
            $version->update(['design' => $this->designs->of($demo, $version)->toArray()]);
        }

        return $this->designs->of($demo, $version);
    }
}
