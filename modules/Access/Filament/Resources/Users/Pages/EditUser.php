<?php

namespace Modules\Access\Filament\Resources\Users\Pages;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Modules\Access\Actions\SaveUser;
use Modules\Access\Filament\Resources\Users\UserResource;
use Modules\Access\Models\User;
use Modules\Shared\Filament\EditPage;

class EditUser extends EditPage
{
    protected static string $resource = UserResource::class;

    protected function store(Model $record, array $data): User
    {
        $user = app(SaveUser::class)->handle(Filament::auth()->user(), $record, $data);

        if ($user->is(Filament::auth()->user()) && $user->wasChanged('password')) {
            $this->keepOwnSession($user);
        }

        return $user;
    }

    /** A new password ends every open session of that user; this keeps the one that made the change. */
    private function keepOwnSession(User $user): void
    {
        session()->put(
            'password_hash_'.Filament::getAuthGuard(),
            Filament::auth()->hashPasswordForCookie($user->getAuthPassword()),
        );
    }
}
