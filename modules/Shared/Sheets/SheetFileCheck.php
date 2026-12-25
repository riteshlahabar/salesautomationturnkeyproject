<?php

namespace Modules\Shared\Sheets;

use ZipArchive;

/**
 * Checks a file before and after it is opened: real type, size, rows and columns.
 */
class SheetFileCheck
{
    private const string ZIP_START = "PK\x03\x04";

    private const string XLS_START = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";

    public function format(string $path, string $fileName): SheetFormat
    {
        $format = SheetFormat::tryFrom(strtolower(pathinfo($fileName, PATHINFO_EXTENSION)));

        if ($format === null) {
            throw new ImportFailed(['Choose a CSV, XLSX or XLS file.']);
        }

        $bytes = is_file($path) ? (int) filesize($path) : 0;

        if ($bytes === 0) {
            throw new ImportFailed(['The file is empty.']);
        }

        if ($bytes > SheetLimits::MAX_KILOBYTES * 1024) {
            throw new ImportFailed(['The file is larger than '.(SheetLimits::MAX_KILOBYTES / 1024).' MB.']);
        }

        if (! $this->contentMatches($format, $path)) {
            throw new ImportFailed(["This is not a real {$format->label()} file. Save it again in Excel and retry."]);
        }

        return $format;
    }

    /**
     * @param  array<int, list<array{string, string}>>  $rows
     */
    public function size(array $rows, int $maxRows = SheetLimits::MAX_ROWS): void
    {
        if ($rows === []) {
            throw new ImportFailed(['The file is empty.']);
        }

        if (array_key_last($rows) > $maxRows + 1) {
            throw new ImportFailed(["The file has more than {$maxRows} rows. Split it into smaller files."]);
        }
    }

    private function contentMatches(SheetFormat $format, string $path): bool
    {
        $start = (string) file_get_contents($path, length: 4096);

        return match ($format) {
            SheetFormat::Xlsx => str_starts_with($start, self::ZIP_START) && $this->unzipsSafely($path),
            SheetFormat::Xls => str_starts_with($start, self::XLS_START),
            SheetFormat::Csv => ! str_contains($start, "\0") && ! str_starts_with($start, 'PK'),
        };
    }

    private function unzipsSafely(string $path): bool
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }

        $total = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $total += $zip->statIndex($index)['size'] ?? 0;
        }

        $zip->close();

        return $total <= SheetLimits::MAX_UNZIPPED_BYTES;
    }
}
