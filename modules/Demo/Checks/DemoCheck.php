<?php

namespace Modules\Demo\Checks;

use Modules\Demo\Data\Finding;

interface DemoCheck
{
    /** @return list<Finding> */
    public function run(DemoFile $file): array;
}
