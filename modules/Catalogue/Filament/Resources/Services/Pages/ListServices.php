<?php

namespace Modules\Catalogue\Filament\Resources\Services\Pages;

use Modules\Catalogue\Filament\Resources\Services\ServiceResource;
use Modules\Catalogue\Sheets\ServiceSheet;
use Modules\Shared\Filament\ListPage;

class ListServices extends ListPage
{
    protected static string $resource = ServiceResource::class;

    protected function sheet(): ServiceSheet
    {
        return new ServiceSheet;
    }
}
