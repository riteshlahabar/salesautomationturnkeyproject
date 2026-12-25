<?php

namespace Modules\Leads\Actions;

use Modules\Leads\Support\BusinessFields;
use Modules\Shared\Sheets\SheetFormat;
use Modules\Shared\Sheets\SheetWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * An empty Excel file with the 13 headings, * on the ones that must be filled.
 */
class MakeSampleFile
{
    public function __construct(private readonly SheetWriter $writer) {}

    public function handle(): BinaryFileResponse
    {
        $headings = [];

        foreach (BusinessFields::LABELS as $field => $label) {
            $headings[] = $label.(in_array($field, BusinessFields::REQUIRED, true) ? '*' : '');
        }

        $path = tempnam(sys_get_temp_dir(), 'sample');
        $this->writer->write(SheetFormat::Xlsx, $path, $headings, []);

        return response()
            ->download($path, 'businesses-sample.xlsx', ['Content-Type' => SheetFormat::Xlsx->mimeType()])
            ->deleteFileAfterSend();
    }
}
