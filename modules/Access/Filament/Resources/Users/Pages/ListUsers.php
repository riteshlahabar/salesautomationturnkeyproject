<?php

namespace Modules\Access\Filament\Resources\Users\Pages;

use Filament\Facades\Filament;
use Modules\Access\Filament\Resources\Users\UserResource;
use Modules\Access\Sheets\UserSheet;
use Modules\Shared\Filament\ListPage;

class ListUsers extends ListPage
{
    protected static string $resource = UserResource::class;

    protected function sheet(): UserSheet
    {
        return new UserSheet(Filament::auth()->user());
    }
}
