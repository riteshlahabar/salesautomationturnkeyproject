<?php

namespace Modules\Access\Filament\Resources\Roles\Pages;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Modules\Access\Actions\SaveRole;
use Modules\Access\Filament\Resources\Roles\RoleResource;
use Modules\Access\Models\Role;
use Modules\Shared\Filament\EditPage;

class EditRole extends EditPage
{
    protected static string $resource = RoleResource::class;

    protected function store(Model $record, array $data): Role
    {
        return app(SaveRole::class)->handle(Filament::auth()->user(), $record, $data);
    }
}
