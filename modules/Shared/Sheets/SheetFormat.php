<?php

namespace Modules\Shared\Sheets;

enum SheetFormat: string
{
    case Csv = 'csv';
    case Xlsx = 'xlsx';
    case Xls = 'xls';

    public function label(): string
    {
        return strtoupper($this->value);
    }

    public function mimeType(): string
    {
        return match ($this) {
            self::Csv => 'text/csv; charset=UTF-8',
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::Xls => 'application/vnd.ms-excel',
        };
    }

    /** PhpSpreadsheet keeps every cell in memory, so Excel files have a lower limit than CSV. */
    public function maxExportRows(): int
    {
        return $this === self::Csv ? 20_000 : 5_000;
    }

    /**
     * @return list<string>
     */
    public static function extensions(): array
    {
        return array_map(fn (self $format): string => $format->value, self::cases());
    }
}
