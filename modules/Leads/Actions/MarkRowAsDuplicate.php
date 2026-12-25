<?php

namespace Modules\Leads\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Exceptions\RowNotInReview;
use Modules\Leads\Models\LeadImportRow;
use Modules\Leads\Services\ReviewDesk;

/**
 * A person decided that the row is a business we already have. The row is kept.
 */
class MarkRowAsDuplicate
{
    public function __construct(private readonly ReviewDesk $desk) {}

    /**
     * @throws RowNotInReview
     */
    public function handle(LeadImportRow $row): void
    {
        DB::transaction(fn () => $this->desk->close($this->desk->open($row), ImportRowStatus::Duplicate));
    }
}
