<?php

namespace Modules\Demo\Services;

use Modules\Demo\Checks\CodeCheck;
use Modules\Demo\Checks\DemoCheck;
use Modules\Demo\Checks\DemoFile;
use Modules\Demo\Checks\InteractionCheck;
use Modules\Demo\Checks\LayoutCheck;
use Modules\Demo\Checks\SampleDataCheck;
use Modules\Demo\Checks\SecretCheck;
use Modules\Demo\Checks\SpecCheck;
use Modules\Demo\Checks\StructureCheck;
use Modules\Demo\Checks\WordingCheck;
use Modules\Demo\Data\DemoReport;
use Modules\Demo\Data\DemoSpec;
use Modules\Demo\Data\Finding;
use Modules\Demo\Exceptions\UnreadableDemo;

/** Tests a demo without a browser. One critical finding is enough to block publishing. */
class DemoChecker
{
    /** Saved with every test; raise it when a check changes. */
    public const VERSION = 'checker-v1';

    /** @param  DemoSpec|null  $spec  When given, the demo must also show everything in it */
    public function check(string $html, ?DemoSpec $spec = null): DemoReport
    {
        if (strlen($html) > config('demo.max_bytes')) {
            return new DemoReport([Finding::critical('size', 'The file is larger than the portal takes.')]);
        }

        try {
            $file = DemoFile::read($html);
        } catch (UnreadableDemo $problem) {
            return new DemoReport([Finding::critical('structure', $problem->getMessage())]);
        }

        $findings = [];

        foreach ($this->checks($spec) as $check) {
            $findings = [...$findings, ...$check->run($file)];
        }

        return new DemoReport($findings);
    }

    /** @return list<DemoCheck> */
    private function checks(?DemoSpec $spec): array
    {
        return array_values(array_filter([
            new StructureCheck,
            new CodeCheck,
            new LayoutCheck,
            new InteractionCheck,
            new SampleDataCheck,
            new WordingCheck,
            new SecretCheck,
            $spec === null ? null : new SpecCheck($spec),
        ]));
    }
}
