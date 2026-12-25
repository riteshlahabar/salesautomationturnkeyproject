<?php

namespace Modules\Leads\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Leads\Models\Business;
use Modules\Leads\Support\BusinessFields;
use Modules\Shared\Sheets\SheetExport;
use Modules\Shared\Sheets\YesNo;

class BusinessSheet extends SheetExport
{
    public function title(): string
    {
        return 'Businesses';
    }

    public function columns(): array
    {
        return ['code' => 'Business ID', ...BusinessFields::LABELS, 'status' => 'Status', 'is_active' => 'Active'];
    }

    /**
     * @param  Business  $record
     */
    public function row(Model $record): array
    {
        return [
            'code' => $record->code,
            ...array_map(strval(...), $record->only(BusinessFields::keys())),
            'status' => $record->status->getLabel(),
            'is_active' => YesNo::text($record->is_active),
        ];
    }
}
