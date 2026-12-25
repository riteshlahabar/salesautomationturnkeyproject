<?php

namespace Modules\Audit\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Models\AuditLog;
use Modules\Audit\Support\AuditValues;
use Modules\Shared\Sheets\SheetExport;
use Modules\Shared\Support\DisplayTime;

class AuditLogSheet extends SheetExport
{
    public function title(): string
    {
        return 'Audit log';
    }

    public function columns(): array
    {
        return [
            'time' => 'Time',
            'user' => 'User',
            'action' => 'Action',
            'record' => 'Record',
            'old_values' => 'Old values',
            'new_values' => 'New values',
            'ip_address' => 'IP address',
        ];
    }

    /**
     * @param  AuditLog  $record
     */
    public function row(Model $record): array
    {
        return [
            'time' => DisplayTime::format($record->created_at),
            'user' => $record->user_name ?? 'System',
            'action' => $record->action->getLabel(),
            'record' => trim("{$record->record_type} {$record->record_name}"),
            'old_values' => AuditValues::text($record->old_values),
            'new_values' => AuditValues::text($record->new_values),
            'ip_address' => (string) $record->ip_address,
        ];
    }
}
