<?php

namespace Modules\Demo\Checks;

use Modules\Demo\Content\SpecParts;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Data\Finding;

/** Everything the solution asks for is there. */
class SpecCheck implements DemoCheck
{
    public function __construct(private readonly DemoSpec $spec) {}

    public function run(DemoFile $file): array
    {
        $findings = [];

        foreach (SpecParts::screens($this->spec) as $id => $screen) {
            if (! $file->has("//section[@data-screen=\"{$id}\"]")) {
                $findings[] = Finding::critical('screens', "The screen \"{$screen['name']}\" is missing.", $id);
            }
        }

        foreach (SpecParts::workflows($this->spec) as $id => $workflow) {
            $steps = count($file->find("//*[@data-kind=\"workflow\"][@id=\"{$id}\"]//*[@data-step]"));

            if ($steps === 0) {
                $findings[] = Finding::critical('workflows', "The workflow \"{$workflow['name']}\" is missing.", $id);
            } elseif ($steps < count($workflow['steps'])) {
                $findings[] = Finding::warning('workflows', "The workflow \"{$workflow['name']}\" has fewer steps than the design.", $id);
            }
        }

        foreach (SpecParts::features($this->spec) as $id => $feature) {
            if (! $file->has("//*[@data-feature=\"{$id}\"][normalize-space()]")) {
                $findings[] = Finding::critical('labels', "The demo does not say that this is only imitated: {$feature}", $id);
            }
        }

        return $findings;
    }
}
