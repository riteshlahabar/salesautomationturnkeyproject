<?php

namespace Modules\Leads\Data;

use Modules\Leads\Matching\Candidate;

/**
 * What saving one part of a file did.
 */
final readonly class PartResult
{
    /**
     * @param  list<Candidate>  $waiting  rows sent for review
     * @param  array<int, int>  $addedRows  id of each new business => row number
     */
    public function __construct(
        public array $waiting,
        public array $addedRows,
    ) {}
}
