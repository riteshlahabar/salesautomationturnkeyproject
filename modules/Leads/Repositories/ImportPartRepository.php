<?php

namespace Modules\Leads\Repositories;

use Modules\Leads\Data\RowDecision;
use Modules\Leads\Matching\MatchKeys;
use Modules\Leads\Models\Business;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Leads\Models\LeadImportRow;

/**
 * Writes many rows at once. Model events do not run here, so the match columns
 * and times are filled in by hand.
 */
class ImportPartRepository
{
    /**
     * @param  list<RowDecision>  $decisions  rows to add; their candidates get the new id
     * @return array<int, int> id of each new business => row number
     */
    public function addBusinesses(LeadImportBatch $batch, array $decisions): array
    {
        if ($decisions === []) {
            return [];
        }

        $now = now();
        $mobiles = [];
        $records = [];

        foreach ($decisions as $decision) {
            $mobiles[] = $decision->row->data['mobile'];
            $records[] = [
                ...$decision->row->data,
                ...array_intersect_key($decision->candidate->values, array_flip(MatchKeys::COLUMNS)),
                'source_upload_id' => $batch->id,
                'source_row_number' => $decision->row->number,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Business::query()->insert($records);

        $ids = Business::query()->whereIn('mobile', $mobiles)->pluck('id', 'mobile')->all();
        $added = [];

        foreach ($decisions as $decision) {
            $id = $ids[$decision->row->data['mobile']];
            $decision->candidate->businessId = $id;
            $added[$id] = $decision->row->number;
        }

        return $added;
    }

    /**
     * @param  list<RowDecision>  $decisions
     */
    public function keepRows(LeadImportBatch $batch, array $decisions): void
    {
        $now = now();

        LeadImportRow::query()->insert(array_map(fn (RowDecision $decision): array => [
            'lead_import_batch_id' => $batch->id,
            'row_number' => $decision->row->number,
            'status' => $decision->status->value,
            'data' => json_encode($decision->row->data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'reasons' => json_encode($decision->reasons, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'matched_business_id' => $decision->matched?->businessId,
            'matched_row_number' => $decision->matched?->waitingRow(),
            'created_at' => $now,
            'updated_at' => $now,
        ], $decisions));
    }

    /**
     * @param  list<RowDecision>  $decisions
     */
    public function count(LeadImportBatch $batch, array $decisions): void
    {
        $counts = array_count_values(array_map(
            fn (RowDecision $decision): string => $decision->status->countColumn(),
            $decisions,
        ));

        LeadImportBatch::query()->whereKey($batch->id)->incrementEach(['total_count' => count($decisions), ...$counts]);
    }
}
