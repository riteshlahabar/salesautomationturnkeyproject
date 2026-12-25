<?php

namespace Modules\Access\Filament\Resources\Roles\Pages;

use Filament\Facades\Filament;
use Modules\Access\Filament\Resources\Roles\RoleResource;
use Modules\Access\Sheets\RoleSheet;
use Modules\Shared\Filament\ListPage;

class ListRoles extends ListPage
{
    protected static string $resource = RoleResource::class;

    protected function sheet(): RoleSheet
    {
        return new RoleSheet(Filament::auth()->user());
    }
}
