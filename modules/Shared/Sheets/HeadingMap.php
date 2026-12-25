<?php

namespace Modules\Shared\Sheets;

/**
 * Matches the heading row of a file to the columns of a list.
 */
class HeadingMap
{
    /**
     * @param  list<string|null>  $headings
     * @return array<int, string> position => column key
     */
    public function match(SheetImport $sheet, array $headings): array
    {
        $known = array_map($this->plain(...), $sheet->columns());
        $map = [];
        $errors = [];

        foreach ($headings as $position => $heading) {
            if ($heading === null) {
                continue;
            }

            $key = array_search($this->plain($heading), $known, true);

            if ($key === false) {
                $errors[] = 'Remove the column "'.mb_substr($heading, 0, 60).'". Allowed columns: '.implode(', ', $sheet->columns()).'.';
            } elseif (in_array($key, $map, true)) {
                $errors[] = "The column \"{$sheet->columns()[$key]}\" is there twice.";
            } else {
                $map[$position] = $key;
            }
        }

        foreach (array_diff($sheet->requiredColumns(), $map) as $missing) {
            $errors[] = "The column \"{$sheet->columns()[$missing]}\" is missing.";
        }

        if ($errors !== []) {
            throw new ImportFailed($errors);
        }

        return $map;
    }

    private function plain(string $heading): string
    {
        return mb_strtolower(trim(str_replace('*', '', $heading)));
    }
}
