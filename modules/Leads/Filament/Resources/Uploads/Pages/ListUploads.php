<?php

namespace Modules\Leads\Filament\Resources\Uploads\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Leads\Filament\Resources\Uploads\UploadResource;
use Modules\Leads\Filament\UploadBusinessesAction;
use Modules\Leads\Sheets\UploadSheet;
use Modules\Shared\Filament\ExportSheetAction;

class ListUploads extends ListRecords
{
    protected static string $resource = UploadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UploadBusinessesAction::make(),
            ExportSheetAction::make(new UploadSheet),
        ];
    }
}
