<?php

namespace Modules\Access\Http\Middleware;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Notifications\Notification;
use Modules\Access\Models\User;

/**
 * Checked on every request, so switching off a user or a role also ends open sessions.
 */
class AuthenticateActiveUser extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof User && ! $user->canSignIn()) {
            Filament::auth()->logout();
            session()->invalidate();
            session()->regenerateToken();

            Notification::make()->title('Your account is switched off.')->danger()->send();
        }

        parent::authenticate($request, $guards);
    }
}
