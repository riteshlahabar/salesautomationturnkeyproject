<?php

namespace Modules\Proposal\Filament\Resources\Proposals\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Proposal\Filament\Resources\Proposals\ProposalResource;
use Modules\Proposal\Sheets\ProposalSheet;
use Modules\Shared\Filament\ExportSheetAction;

class ListProposals extends ListRecords
{
    protected static string $resource = ProposalResource::class;

    protected function getHeaderActions(): array
    {
        return [ExportSheetAction::make(new ProposalSheet)];
    }
}
