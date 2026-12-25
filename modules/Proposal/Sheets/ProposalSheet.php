<?php

namespace Modules\Proposal\Sheets;

use Illuminate\Database\Eloquent\Model;
use Modules\Proposal\Models\Proposal;
use Modules\Proposal\Services\ProposalStates;
use Modules\Shared\Sheets\SheetExport;
use Modules\Shared\Support\DisplayTime;
use Modules\Shared\Support\Money;

class ProposalSheet extends SheetExport
{
    public function title(): string
    {
        return 'Proposals';
    }

    public function columns(): array
    {
        return [
            'business' => 'Business name',
            'version' => 'Version',
            'status' => 'Status',
            'price' => 'Price (rupees)',
            'plus_price' => 'Price with extras (rupees)',
            'sent_at' => 'Sent on',
            'link' => 'Link',
        ];
    }

    public function relations(): array
    {
        return ['business', 'latestVersion', 'sent.versions'];
    }

    /**
     * @param  Proposal  $record
     */
    public function row(Model $record): array
    {
        return [
            'business' => $record->business->business_name,
            'version' => $record->latestVersion->version,
            'status' => app(ProposalStates::class)->newest($record)->getLabel(),
            'price' => Money::plain($record->latestVersion->essentials_price_paise),
            'plus_price' => Money::plain($record->latestVersion->plus_price_paise),
            'sent_at' => DisplayTime::format($record->sent?->versions->sortBy('version')->last()?->sent_at),
            'link' => (string) $record->sent?->url,
        ];
    }
}
