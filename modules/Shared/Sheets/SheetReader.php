<?php

namespace Modules\Shared\Sheets;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Reader\BaseReader;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

/**
 * Reads the first sheet as plain text. Formulas are refused, never calculated.
 */
class SheetReader
{
    public function __construct(private readonly SheetFileCheck $check) {}

    /**
     * @return array<int, list<string|null>> row number => cells; row 1 is the heading row
     */
    public function read(string $path, string $fileName, int $maxRows = SheetLimits::MAX_ROWS): array
    {
        $format = $this->check->format($path, $fileName);

        try {
            $reader = $this->reader($format, $maxRows);

            if ($format !== SheetFormat::Csv) {
                $reader->setLoadSheetsOnly([$reader->listWorksheetNames($path)[0]]);
            }

            $spreadsheet = $reader->load($path);
        } catch (Throwable) {
            throw new ImportFailed(['The file could not be read. Save it again in Excel and retry.']);
        }

        try {
            return $this->rows($spreadsheet->getSheet(0), $maxRows);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    private function reader(SheetFormat $format, int $maxRows): BaseReader
    {
        $reader = match ($format) {
            SheetFormat::Csv => (new Csv)->setInputEncoding(Csv::GUESS_ENCODING)->setValueBinder(new StringValueBinder),
            SheetFormat::Xlsx => new Xlsx,
            SheetFormat::Xls => new Xls,
        };

        return $reader
            ->setReadDataOnly(true)
            ->setReadEmptyCells(false)
            ->setAllowExternalImages(false)
            ->setReadFilter(new FirstRowsFilter($maxRows));
    }

    /**
     * @return array<int, list<string|null>>
     */
    private function rows(Worksheet $sheet, int $maxRows): array
    {
        $rows = [];
        $formulas = [];

        foreach ($sheet->getCoordinates() as $coordinate) {
            $cell = $sheet->getCell($coordinate);
            $row = $cell->getRow();

            if ($cell->isFormula()) {
                $formulas[] = "Row {$row}: cell {$coordinate} has a formula. Paste it as a value.";

                continue;
            }

            $text = $this->text($cell);

            if ($text !== null) {
                $rows[$row][] = [$cell->getColumn(), $text];
            }
        }

        if ($formulas !== []) {
            throw new ImportFailed($formulas);
        }

        ksort($rows);
        $this->check->size($rows, $maxRows);

        return $this->align($rows);
    }

    /**
     * @param  array<int, list<array{string, string}>>  $rows
     * @return array<int, list<string|null>>
     */
    private function align(array $rows): array
    {
        $letters = range('A', 'Z');
        $width = array_merge($letters, array_map(fn (string $letter): string => 'A'.$letter, $letters));
        $width = array_slice($width, 0, SheetLimits::MAX_COLUMNS + 1);

        return array_map(function (array $cells) use ($width): array {
            $byColumn = array_column($cells, 1, 0);

            return array_map(fn (string $column): ?string => $byColumn[$column] ?? null, $width);
        }, $rows);
    }

    private function text(Cell $cell): ?string
    {
        $value = $cell->getValue();

        $text = match (true) {
            $value instanceof RichText => $value->getPlainText(),
            is_bool($value) => YesNo::text($value),
            default => (string) $value,
        };

        $text = trim(str_replace("\0", '', mb_scrub($text, 'UTF-8')));
        $text = trim(FormulaGuard::restore($text));

        return $text === '' ? null : $text;
    }
}
