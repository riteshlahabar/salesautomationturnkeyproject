<?php

namespace Modules\Leads\Services;

use Modules\Leads\Data\ImportedRow;
use Modules\Leads\Data\ImportProgress;
use Modules\Leads\Data\RowDecision;
use Modules\Leads\Enums\ImportRowStatus;
use Modules\Leads\Matching\Candidate;
use Modules\Leads\Matching\MatchIndex;

/**
 * Decides which rows are new, duplicate, for review or wrong.
 */
class RowSorter
{
    public function __construct(private readonly BusinessMatcher $matcher) {}

    /**
     * @param  list<ImportedRow>  $rows
     * @return list<RowDecision>
     */
    public function sort(array $rows, ImportProgress $progress): array
    {
        $values = [];

        foreach ($rows as $row) {
            if ($row->problems === []) {
                $values[$row->number] = $this->matcher->values($row->data);
            }
        }

        $index = $this->matcher->index(array_values($values), $progress);

        return array_map(fn (ImportedRow $row): RowDecision => isset($values[$row->number])
            ? $this->compare($row, $values[$row->number], $index)
            : new RowDecision($row, ImportRowStatus::Invalid, $row->problems), $rows);
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function compare(ImportedRow $row, array $values, MatchIndex $index): RowDecision
    {
        $match = $index->find($values);

        if ($match?->isCertain) {
            return new RowDecision($row, ImportRowStatus::Duplicate, $match->reasons, $match->candidate);
        }

        $candidate = new Candidate((string) $row->data['business_name'], $values, rowNumber: $row->number);
        $index->add($candidate);

        return $match === null
            ? new RowDecision($row, ImportRowStatus::Added, candidate: $candidate)
            : new RowDecision($row, ImportRowStatus::Review, $match->reasons, $match->candidate, $candidate);
    }
}
