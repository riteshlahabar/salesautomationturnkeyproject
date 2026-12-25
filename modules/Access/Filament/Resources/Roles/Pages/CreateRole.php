<?php

namespace Modules\Access\Filament\Resources\Roles\Pages;

use Filament\Facades\Filament;
use Modules\Access\Actions\SaveRole;
use Modules\Access\Filament\Resources\Roles\RoleResource;
use Modules\Access\Models\Role;
use Modules\Shared\Filament\CreatePage;

class CreateRole extends CreatePage
{
    protected static string $resource = RoleResource::class;

    protected function store(array $data): Role
    {
        return app(SaveRole::class)->handle(Filament::auth()->user(), null, $data);
    }
}
