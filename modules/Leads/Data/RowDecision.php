<?php

namespace Modules\Leads\Data;

use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Matching\Candidate;

/**
 * What happens to one row of the file, before anything is saved.
 */
final readonly class RowDecision
{
    /**
     * @param  array<string, string>  $reasons  field => message
     * @param  Candidate|null  $matched  what the row is, or could be, the same as
     * @param  Candidate|null  $candidate  the row itself, for later rows to match; null for a duplicate or wrong row
     */
    public function __construct(
        public ImportedRow $row,
        public ImportRowStatus $status,
        public array $reasons = [],
        public ?Candidate $matched = null,
        public ?Candidate $candidate = null,
    ) {}
}
