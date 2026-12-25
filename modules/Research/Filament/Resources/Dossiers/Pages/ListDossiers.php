<?php

namespace Modules\Research\Filament\Resources\Dossiers\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Research\Filament\Resources\Dossiers\DossierResource;
use Modules\Research\Sheets\ResearchSheet;
use Modules\Shared\Filament\ExportSheetAction;

class ListDossiers extends ListRecords
{
    protected static string $resource = DossierResource::class;

    protected function getHeaderActions(): array
    {
        return [ExportSheetAction::make(new ResearchSheet)];
    }
}
