<?php

namespace Modules\Shared\Sheets;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Shared\Exceptions\ActionRefused;
use Modules\Shared\Support\DisplayTime;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportSheet
{
    public function __construct(private readonly SheetWriter $writer) {}

    /**
     * @param  Builder<Model>  $query  the list as the user filtered and sorted it
     */
    public function handle(SheetExport $sheet, SheetFormat $format, Builder $query): StreamedResponse
    {
        $limit = $format->maxExportRows();

        if ($query->clone()->reorder()->count() > $limit) {
            throw new ActionRefused("More than {$limit} rows. Search first to make the list shorter, then export.");
        }

        $path = tempnam(sys_get_temp_dir(), 'export');
        $rows = $query->with($sheet->relations())->lazy(500)->map(fn (Model $record): array => $sheet->row($record));

        $this->writer->write($format, $path, array_values($sheet->columns()), $rows);

        return response()->streamDownload(function () use ($path): void {
            try {
                readfile($path);
            } finally {
                @unlink($path);
            }
        }, $this->fileName($sheet, $format), ['Content-Type' => $format->mimeType()]);
    }

    private function fileName(SheetExport $sheet, SheetFormat $format): string
    {
        return Str::slug($sheet->title()).'-'.now(DisplayTime::TIMEZONE)->format('d-m-Y').'.'.$format->value;
    }
}
