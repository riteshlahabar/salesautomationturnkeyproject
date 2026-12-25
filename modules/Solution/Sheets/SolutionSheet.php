<?php

namespace Modules\Solution\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Sheets\SheetExport;
use Modules\Shared\Support\DisplayTime;
use Modules\Shared\Support\Money;
use Modules\Solution\Models\Solution;

/** Every user of the list can export it, so it holds no cost, margin or minimum price. */
class SolutionSheet extends SheetExport
{
    public function title(): string
    {
        return 'Solutions';
    }

    public function columns(): array
    {
        return [
            'business' => 'Business name',
            'mobile' => 'Mobile',
            'title' => 'Title',
            'version' => 'Version',
            'status' => 'Status',
            'status_reason' => 'Reason',
            'complexity' => 'Complexity',
            'price' => 'Price (rupees)',
            'created_at' => 'Started on',
        ];
    }

    public function relations(): array
    {
        return ['business', 'currentPrice'];
    }

    /**
     * @param  Solution  $record
     */
    public function row(Model $record): array
    {
        return [
            'business' => $record->business->business_name,
            'mobile' => $record->business->mobile,
            'title' => (string) $record->title,
            'version' => $record->version,
            'status' => $record->status->getLabel(),
            'status_reason' => (string) $record->status_reason,
            'complexity' => $record->complexity?->getLabel() ?? '',
            'price' => $record->currentPrice === null ? '' : Money::plain($record->currentPrice->price_paise),
            'created_at' => DisplayTime::format($record->created_at),
        ];
    }
}
