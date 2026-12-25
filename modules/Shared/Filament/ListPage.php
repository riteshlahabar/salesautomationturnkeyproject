<?php

namespace Modules\Shared\Filament;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Shared\Sheets\SheetImport;

/**
 * A list with Add, Import and Export buttons.
 */
abstract class ListPage extends ListRecords
{
    abstract protected function sheet(): SheetImport;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ImportSheetAction::make($this->sheet()),
            ExportSheetAction::make($this->sheet()),
        ];
    }
}
