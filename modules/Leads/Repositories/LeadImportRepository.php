<?php

namespace Modules\Leads\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Leads\Data\ListOptions;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Enums\ImportStatus;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;

/**
 * Lists of uploads and of the rows that were not added straight away.
 */
class LeadImportRepository
{
    use SortedPages;

    public const array BATCH_SORTABLE = [
        'file_name', 'status', 'total_count', 'added_count', 'duplicate_count', 'review_count', 'invalid_count', 'created_at',
    ];

    public const array ROW_SORTABLE = ['row_number', 'status', 'created_at'];

    /**
     * @return LengthAwarePaginator<int, LeadImportBatch>
     */
    public function batches(?string $fileName = null, ?ImportStatus $status = null, ListOptions $options = new ListOptions): LengthAwarePaginator
    {
        $query = LeadImportBatch::query()
            ->when(filled($fileName), fn (Builder $query) => $query->whereLike('file_name', $this->containing(trim($fileName))))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status));

        return $this->page($query, $options, self::BATCH_SORTABLE, 'created_at', true);
    }

    public function hasRunning(): bool
    {
        return LeadImportBatch::query()->where('status', ImportStatus::Processing)->exists();
    }

    /**
     * Gives later rows of the same file, that matched this row while it waited for review, its business.
     * A row that was marked as duplicate passes it on to the rows that matched it.
     */
    public function linkRowsLike(LeadImportRow $row, int $businessId): void
    {
        $numbers = [$row->row_number];

        while ($numbers !== []) {
            $ids = LeadImportRow::query()
                ->where('lead_import_batch_id', $row->lead_import_batch_id)
                ->whereIn('matched_row_number', $numbers)
                ->whereNull('matched_business_id')
                ->pluck('id');

            LeadImportRow::query()->whereKey($ids)->update(['matched_business_id' => $businessId]);
            $numbers = LeadImportRow::query()->whereKey($ids)->where('status', ImportRowStatus::Duplicate)->pluck('row_number')->all();
        }
    }

    /**
     * Rows of one upload, or of all uploads.
     *
     * @return LengthAwarePaginator<int, LeadImportRow>
     */
    public function rows(?int $batchId = null, ?ImportRowStatus $status = null, ListOptions $options = new ListOptions): LengthAwarePaginator
    {
        $query = LeadImportRow::query()
            ->with(['batch', 'matchedBusiness'])
            ->when($batchId !== null, fn (Builder $query) => $query->where('lead_import_batch_id', $batchId))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status));

        return $this->page($query, $options, self::ROW_SORTABLE, $batchId === null ? 'created_at' : 'row_number', $batchId === null);
    }
}
