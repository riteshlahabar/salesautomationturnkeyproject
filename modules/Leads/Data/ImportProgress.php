<?php

namespace Modules\Leads\Data;

use Modules\Leads\Matching\Candidate;

/**
 * What the next part of a file must know about the parts before it.
 */
final class ImportProgress
{
    /** @var list<Candidate> rows waiting for review, so not in `businesses` */
    public array $waiting = [];

    /** @var array<int, int> business id => row number */
    public array $addedRows = [];

    public function remember(PartResult $result): void
    {
        array_push($this->waiting, ...$result->waiting);
        $this->addedRows += $result->addedRows;
    }
}
