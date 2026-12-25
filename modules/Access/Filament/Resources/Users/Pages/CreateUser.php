<?php

namespace Modules\Access\Filament\Resources\Users\Pages;

use Filament\Facades\Filament;
use Modules\Access\Actions\SaveUser;
use Modules\Access\Filament\Resources\Users\UserResource;
use Modules\Access\Models\User;
use Modules\Shared\Filament\CreatePage;

class CreateUser extends CreatePage
{
    protected static string $resource = UserResource::class;

    protected function store(array $data): User
    {
        return app(SaveUser::class)->handle(Filament::auth()->user(), null, $data);
    }
}
