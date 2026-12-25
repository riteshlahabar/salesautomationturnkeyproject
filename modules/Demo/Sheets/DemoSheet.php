<?php

namespace Modules\Demo\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Demo\Models\Demo;
use Modules\Shared\Sheets\SheetExport;
use Modules\Shared\Support\DisplayTime;

class DemoSheet extends SheetExport
{
    public function title(): string
    {
        return 'Demos';
    }

    public function columns(): array
    {
        return [
            'business' => 'Business name',
            'solution' => 'Solution',
            'version' => 'Version',
            'status' => 'Status',
            'critical' => 'Critical defects',
            'warnings' => 'Warnings',
            'updated_at' => 'Last change',
            'failure_reason' => 'Problem',
        ];
    }

    public function relations(): array
    {
        return ['business', 'solution', 'latestVersion.latestTest'];
    }

    /**
     * @param  Demo  $record
     */
    public function row(Model $record): array
    {
        $test = $record->latestVersion?->latestTest;

        return [
            'business' => $record->business->business_name,
            'solution' => (string) $record->solution?->title,
            'version' => $record->latestVersion->version ?? '',
            'status' => $record->status->getLabel(),
            'critical' => $test->critical_count ?? '',
            'warnings' => $test->warning_count ?? '',
            'updated_at' => DisplayTime::format($record->updated_at),
            'failure_reason' => (string) $record->failure_reason,
        ];
    }
}
