<?php

namespace Modules\Catalogue\Filament\Resources\Components\Pages;

use Modules\Catalogue\Filament\Resources\Components\ComponentResource;
use Modules\Catalogue\Sheets\ComponentSheet;
use Modules\Shared\Filament\ListPage;

class ListComponents extends ListPage
{
    protected static string $resource = ComponentResource::class;

    protected function sheet(): ComponentSheet
    {
        return new ComponentSheet;
    }
}
