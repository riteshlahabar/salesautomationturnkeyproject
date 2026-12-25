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
        return [...BusinessFields::LABELS, 'is_active' => 'Active'];
    }

    /**
     * @param  Business  $record
     */
    public function row(Model $record): array
    {
        return [
            ...array_map(strval(...), $record->only(BusinessFields::keys())),
            'is_active' => YesNo::text($record->is_active),
        ];
    }
}
