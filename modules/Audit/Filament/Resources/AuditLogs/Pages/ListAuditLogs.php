<?php

namespace Modules\Audit\Filament\Resources\AuditLogs\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Audit\Filament\Resources\AuditLogs\AuditLogResource;
use Modules\Audit\Sheets\AuditLogSheet;
use Modules\Shared\Filament\ExportSheetAction;

class ListAuditLogs extends ListRecords
{
    protected static string $resource = AuditLogResource::class;

    protected function getHeaderActions(): array
    {
        return [ExportSheetAction::make(new AuditLogSheet)];
    }
}
