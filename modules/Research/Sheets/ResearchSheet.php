<?php

namespace Modules\Research\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Research\Models\ResearchDossier;
use Modules\Shared\Sheets\SheetExport;
use Modules\Shared\Support\DisplayTime;

class ResearchSheet extends SheetExport
{
    public function title(): string
    {
        return 'Research';
    }

    public function columns(): array
    {
        return [
            'business' => 'Business name',
            'mobile' => 'Mobile',
            'city' => 'City/Village',
            'version' => 'Version',
            'status' => 'Status',
            'score' => 'Score',
            'category' => 'Category',
            'next_action' => 'Next step',
            'completed_at' => 'Finished on',
            'failure_reason' => 'Problem',
        ];
    }

    public function relations(): array
    {
        return ['business', 'score'];
    }

    /**
     * @param  ResearchDossier  $record
     */
    public function row(Model $record): array
    {
        return [
            'business' => $record->business->business_name,
            'mobile' => $record->business->mobile,
            'city' => $record->business->city_village,
            'version' => $record->version,
            'status' => $record->status->getLabel(),
            'score' => $record->score->total ?? '',
            'category' => $record->score?->category->getLabel() ?? '',
            'next_action' => $record->score->next_action ?? '',
            'completed_at' => DisplayTime::format($record->completed_at),
            'failure_reason' => (string) $record->failure_reason,
        ];
    }
}
