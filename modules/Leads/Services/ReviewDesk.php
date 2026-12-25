<?php

namespace Modules\Leads\Services;

use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Exceptions\RowNotInReview;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;
use Modules\Leads\Repositories\LeadImportRepository;

/**
 * Opens and closes one row that waits for review. Call inside a transaction.
 */
class ReviewDesk
{
    public function __construct(private readonly LeadImportRepository $imports) {}

    /**
     * Locks the row, so that two people cannot decide it at the same time.
     *
     * @throws RowNotInReview
     */
    public function open(LeadImportRow $row): LeadImportRow
    {
        $current = LeadImportRow::query()->lockForUpdate()->find($row->id);

        return $current?->status === ImportRowStatus::Review ? $current : throw new RowNotInReview;
    }

    /**
     * @param  int|null  $businessId  the business this row turned out to be; null while that is not known
     */
    public function close(LeadImportRow $row, ImportRowStatus $status, ?int $businessId): void
    {
        $row->fill(['status' => $status])->save();

        LeadImportBatch::query()->whereKey($row->lead_import_batch_id)->incrementEach([
            ImportRowStatus::Review->countColumn() => -1,
            $status->countColumn() => 1,
        ]);

        if ($businessId !== null) {
            $this->imports->linkRowsLike($row, $businessId);
        }
    }
}
