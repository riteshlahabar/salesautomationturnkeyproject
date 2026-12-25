<?php

namespace Modules\Leads\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Leads\Models\LeadImportRow;
use Modules\Leads\Support\BusinessFields;
use Modules\Shared\Sheets\SheetExport;

/**
 * Has the 13 columns too, so wrong rows can be corrected in the file and uploaded again.
 */
class UploadRowSheet extends SheetExport
{
    public function title(): string
    {
        return 'Upload rows';
    }

    public function columns(): array
    {
        return [
            'row_number' => 'Row',
            'status' => 'Result',
            'reasons' => 'Reason',
            'matched' => 'Matched with',
            ...BusinessFields::LABELS,
        ];
    }

    public function relations(): array
    {
        return ['matchedBusiness'];
    }

    /**
     * @param  LeadImportRow  $record
     */
    public function row(Model $record): array
    {
        $cells = [
            'row_number' => $record->row_number,
            'status' => $record->status->getLabel(),
            'reasons' => implode(' ', $record->reasons),
            'matched' => (string) $record->matchedBusiness?->business_name,
        ];

        foreach (BusinessFields::keys() as $field) {
            $cells[$field] = (string) ($record->data[$field] ?? '');
        }

        return $cells;
    }
}
