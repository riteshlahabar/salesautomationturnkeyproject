<?php

namespace Modules\Demo\Actions;

use Modules\Ai\Contracts\AiClient;
use Modules\Demo\Content\ContentTidy;
use Modules\Demo\Data\DemoReport;
use Modules\Demo\Data\Finding;
use Modules\Demo\Models\Demo;
use Modules\Demo\Models\DemoVersion;
use Modules\Demo\Prompts\DemoPrompt;
use Modules\Demo\Repositories\DemoRepository;

/** Asks only for the parts with a critical defect; the rest of the demo stays as it was tested. */
class RepairDemo
{
    public function __construct(
        private readonly AiClient $ai,
        private readonly ContentTidy $tidy,
        private readonly DemoRepository $demos,
    ) {}

    public function handle(Demo $demo, DemoVersion $version, DemoReport $report): DemoVersion
    {
        $spec = $demo->demoSpec();
        $parts = array_values(array_unique(array_map(fn (Finding $finding): string => (string) $finding->part, $report->critical())));
        $findings = array_values(array_filter($report->findings, fn (Finding $finding): bool => in_array($finding->part, $parts, true)));
        $answer = $this->ai->structured(DemoPrompt::repair($demo->business, $spec, $version->content, $findings))->data;
        $content = $this->tidy->merge($version->content, $this->tidy->tidy($answer, $spec), $parts);

        return $this->demos->addVersion($demo, $content, $version->repair_attempt + 1);
    }
}
