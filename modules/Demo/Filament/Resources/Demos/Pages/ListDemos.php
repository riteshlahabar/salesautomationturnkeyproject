<?php

namespace Modules\Demo\Filament\Resources\Demos\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Demo\Filament\Resources\Demos\DemoResource;
use Modules\Demo\Sheets\DemoSheet;
use Modules\Shared\Filament\ExportSheetAction;

class ListDemos extends ListRecords
{
    protected static string $resource = DemoResource::class;

    protected function getHeaderActions(): array
    {
        return [ExportSheetAction::make(new DemoSheet)];
    }
}
