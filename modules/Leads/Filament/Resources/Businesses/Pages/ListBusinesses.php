<?php

namespace Modules\Leads\Filament\Resources\Businesses\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Leads\Filament\Resources\Businesses\BusinessResource;
use Modules\Leads\Filament\UploadBusinessesAction;
use Modules\Leads\Sheets\BusinessSheet;
use Modules\Shared\Filament\ExportSheetAction;

class ListBusinesses extends ListRecords
{
    protected static string $resource = BusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            UploadBusinessesAction::make(),
            ExportSheetAction::make(new BusinessSheet),
        ];
    }
}
