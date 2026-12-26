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
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Modules\Access\Filament\Pages\Login;
use Modules\Access\Http\Middleware\AuthenticateActiveUser;
use Modules\Dashboard\Filament\Pages\Dashboard;
use Modules\Dashboard\Filament\Pages\ProposalEngagement;
use Modules\Dashboard\Http\OpenFirstPage;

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
            ->brandLogo(fn (): View => view('shared::brand'))
            ->brandLogoHeight('2.25rem')
            ->sidebarWidth('17rem')
            ->collapsibleNavigationGroups(false)
            ->colors(['primary' => Color::Blue, 'gray' => Color::Slate])
            ->pages([Dashboard::class, ProposalEngagement::class])
            ->authenticatedRoutes(fn () => Route::get('/', OpenFirstPage::class)->name('home'))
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
