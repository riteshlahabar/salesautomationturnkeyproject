<?php

namespace Modules\Shared\Sheets;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Writes rows to a file. Text is always stored as text, never as a formula.
 */
class SheetWriter
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<array<string, string|int>>  $rows
     */
    public function write(SheetFormat $format, string $path, array $headings, iterable $rows): void
    {
        $format === SheetFormat::Csv
            ? $this->writeCsv($path, $headings, $rows)
            : $this->writeExcel($format, $path, $headings, $rows);
    }

    /**
     * @param  list<string>  $headings
     * @param  iterable<array<string, string|int>>  $rows
     */
    private function writeCsv(string $path, array $headings, iterable $rows): void
    {
        $file = fopen($path, 'wb');
        fwrite($file, "\xEF\xBB\xBF");
        fputcsv($file, $headings, escape: '');

        foreach ($rows as $row) {
            $cells = array_map(fn (string|int $value): string|int => is_int($value) ? $value : FormulaGuard::protect($value), $row);
            fputcsv($file, $cells, escape: '');
        }

        fclose($file);
    }

    /**
     * @param  list<string>  $headings
     * @param  iterable<array<string, string|int>>  $rows
     */
    private function writeExcel(SheetFormat $format, string $path, array $headings, iterable $rows): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([$headings]);
        $sheet->getStyle($sheet->calculateWorksheetDimension())->getFont()->setBold(true);
        $line = 1;

        foreach ($rows as $row) {
            $line++;

            foreach (array_values($row) as $index => $value) {
                if ($value === '') {
                    continue;
                }

                is_int($value)
                    ? $sheet->setCellValueExplicit([$index + 1, $line], $value, DataType::TYPE_NUMERIC)
                    : $sheet->setCellValueExplicit([$index + 1, $line], FormulaGuard::protect($value), DataType::TYPE_STRING);
            }
        }

        $writer = $format === SheetFormat::Xlsx ? new Xlsx($spreadsheet) : new Xls($spreadsheet);
        $writer->setPreCalculateFormulas(false)->save($path);
        $spreadsheet->disconnectWorksheets();
    }
}
