<?php

namespace Modules\Demo\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Ai\Contracts\AiClient;
use Modules\Audit\Services\AuditRecorder;
use Modules\Demo\Content\ContentTidy;
use Modules\Demo\Data\DemoReport;
use Modules\Demo\Data\Finding;
use Modules\Demo\Design\DesignChooser;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Prompts\DemoPrompt;
use Modules\Demo\Repositories\DemoRepository;

/** Asks only for the parts with a critical defect; the rest of the demo and its look stay as they were tested. */
class RepairDemo
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly ContentTidy $tidy,
        private readonly DesignChooser $designs,
        private readonly DemoRepository $demos,
        private readonly AuditRecorder $audit,
    ) {}

    public function handle(Demo $demo, DemoVersion $version, DemoReport $report): DemoVersion
    {
        $spec = $demo->demoSpec();
        $parts = array_values(array_unique(array_map(fn (Finding $finding): string => (string) $finding->part, $report->critical())));
        $findings = array_values(array_filter($report->findings, fn (Finding $finding): bool => in_array($finding->part, $parts, true)));
        $answer = $this->ai->structured(DemoPrompt::repair($demo->business, $spec, $version->content, $findings));
        $content = $this->tidy->merge($version->content, $this->tidy->tidy($answer->data, $spec), $parts);

        return DB::transaction(function () use ($demo, $content, $version, $answer): DemoVersion {
            $repaired = $this->demos->addVersion($demo, $content, $this->designs->of($demo, $version), $version->repair_attempt + 1);
            $this->audit->madeByAi($repaired, 'Demo repair', $answer->usageId);

            return $repaired;
        });
    }
}
