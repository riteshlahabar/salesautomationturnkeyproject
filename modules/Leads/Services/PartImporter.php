<?php

namespace Modules\Leads\Services;

use Modules\Leads\Data\ImportedRow;
use Modules\Leads\Data\ImportProgress;
use Modules\Leads\Data\PartResult;
use Modules\Leads\Data\RowDecision;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Repositories\ImportPartRepository;

/**
 * Saves one part of a file with a fixed number of queries. Call inside BusinessWriteLock.
 */
class PartImporter
{
    public function __construct(
        private readonly RowSorter $sorter,
        private readonly ImportPartRepository $store,
    ) {}

    /**
     * @param  list<ImportedRow>  $rows
     */
    public function import(LeadImportBatch $batch, array $rows, ImportProgress $progress): PartResult
    {
        $decisions = $this->sorter->sort($rows, $progress);
        $new = $this->with($decisions, ImportRowStatus::Added);

        // Later rows of this part may match a new one, so the ids are needed first.
        $addedRows = $this->store->addBusinesses($batch, $new);

        $this->store->keepRows($batch, array_values(array_filter(
            $decisions,
            fn (RowDecision $decision): bool => $decision->status !== ImportRowStatus::Added,
        )));

        $this->store->count($batch, $decisions);

        return new PartResult(
            array_map(fn (RowDecision $decision) => $decision->candidate, $this->with($decisions, ImportRowStatus::Review)),
            $addedRows,
        );
    }

    /**
     * @param  list<RowDecision>  $decisions
     * @return list<RowDecision>
     */
    private function with(array $decisions, ImportRowStatus $status): array
    {
        return array_values(array_filter($decisions, fn (RowDecision $decision): bool => $decision->status === $status));
    }
}
