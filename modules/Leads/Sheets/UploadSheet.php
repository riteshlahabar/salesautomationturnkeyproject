<?php

namespace Modules\Leads\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Leads\Models\LeadImportBatch;
use Modules\Shared\Sheets\SheetExport;
use Modules\Shared\Support\DisplayTime;

class UploadSheet extends SheetExport
{
    public function title(): string
    {
        return 'Uploads';
    }

    public function columns(): array
    {
        return [
            'time' => 'Time',
            'file_name' => 'File',
            'uploader' => 'Uploaded by',
            'status' => 'Status',
            'total_count' => 'Rows',
            'added_count' => 'Added',
            'duplicate_count' => 'Duplicate',
            'review_count' => 'To review',
            'invalid_count' => 'Wrong',
            'failure_reason' => 'Problem',
        ];
    }

    public function relations(): array
    {
        return ['uploader'];
    }

    /**
     * @param  LeadImportBatch  $record
     */
    public function row(Model $record): array
    {
        return [
            'time' => DisplayTime::format($record->created_at),
            'file_name' => $record->file_name,
            'uploader' => (string) $record->uploader?->name,
            'status' => $record->status->getLabel(),
            ...$record->only(['total_count', 'added_count', 'duplicate_count', 'review_count', 'invalid_count']),
            'failure_reason' => (string) $record->failure_reason,
        ];
    }
}
