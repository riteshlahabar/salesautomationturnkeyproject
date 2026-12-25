<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Modules\Access\Filament\Pages\Login;
use Modules\Access\Http\Middleware\AuthenticateActiveUser;

class AdminPanelProvider extends PanelProvider
{
    /** Modules with admin screens in Filament/Resources. */
    private const array MODULES = ['Leads', 'Research', 'Solution', 'Demo', 'Proposal', 'Access', 'Catalogue', 'Audit'];

    public function panel(Panel $panel): Panel
    {
        $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName(config('app.name'))
            ->colors(['primary' => Color::Blue])
            ->globalSearch(false)
            ->strictAuthorization()
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('shared::panel-head'))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([AuthenticateActiveUser::class], isPersistent: true);

        foreach (self::MODULES as $module) {
            $panel->discoverResources(
                in: base_path("modules/{$module}/Filament/Resources"),
                for: "Modules\\{$module}\\Filament\\Resources",
            );
        }

        return $panel;
    }
}
