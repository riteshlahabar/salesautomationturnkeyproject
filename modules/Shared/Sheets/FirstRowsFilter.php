<?php

namespace Modules\Shared\Sheets;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * Reads the heading row, the allowed rows and one more, so a file that is too long is noticed.
 */
class FirstRowsFilter implements IReadFilter
{
    public function __construct(private readonly int $maxRows = SheetLimits::MAX_ROWS) {}

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row <= $this->maxRows + 2
            && Coordinate::columnIndexFromString($columnAddress) <= SheetLimits::MAX_COLUMNS + 1;
    }
}
