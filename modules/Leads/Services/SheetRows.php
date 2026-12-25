<?php

namespace Modules\Leads\Services;

use Generator;
use Modules\Leads\Data\ImportedRow;
use Modules\Leads\Exceptions\UnusableSheet;
use Modules\Leads\Headings\HeadingMap;
use Modules\Leads\Support\BusinessInput;
use Modules\Leads\Validation\BusinessValidator;

/**
 * Reads the rows of any file one by one. The first filled row holds the headings.
 */
class SheetRows
{
    public function __construct(private readonly BusinessValidator $validator) {}

    /**
     * Keys that start at 0 are plain positions; any other key is the row number in the file.
     *
     * @param  iterable<int, array<int|string, mixed>>  $rows
     * @return Generator<int, ImportedRow>
     *
     * @throws UnusableSheet
     */
    public function read(iterable $rows): Generator
    {
        $headings = null;
        $number = 0;
        $offset = null;

        foreach ($rows as $key => $cells) {
            $offset ??= $key === 0 ? 1 : 0;
            $number = is_int($key) ? max($key + $offset, $number + 1) : $number + 1;

            if ($headings === null) {
                $headings = $this->isBlank($cells) ? null : HeadingMap::from($cells);

                continue;
            }

            $data = $headings->read($cells);

            if ($data !== null) {
                yield new ImportedRow($number, $data, $this->validator->problems($data));
            }
        }

        if ($headings === null) {
            throw new UnusableSheet(['The file is empty.']);
        }
    }

    /**
     * @param  array<int|string, mixed>  $cells
     */
    private function isBlank(array $cells): bool
    {
        return array_filter($cells, fn (mixed $cell): bool => BusinessInput::text($cell) !== null) === [];
    }
}
