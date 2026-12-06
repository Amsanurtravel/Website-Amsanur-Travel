<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\View\View;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile(isSimple: false)
            ->unsavedChangesAlerts()
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('components.favicons'))
            ->brandName('Amsa Nur')
            // The mark plus "Dasbor Admin", so staff can tell the panel from the public site at a glance.
            // Inline styles: the panel's stylesheet does not include the site's Tailwind classes.
            ->brandLogo(fn (): HtmlString => new HtmlString(
                '<span style="display:flex;align-items:center;gap:0.625rem;height:100%">'
                .'<img src="'.e(asset('images/amsa-nur-mark.png')).'" alt="Amsa Nur" style="height:100%;width:auto">'
                .'<span style="font-size:1.125rem;font-weight:700;white-space:nowrap">Dasbor Admin</span>'
                .'</span>'
            ))
            ->brandLogoHeight('2.5rem')
            ->colors([
                // The blue of the Amsa Nur logo.
                'primary' => Color::hex('#1d4898'),
            ])
            ->navigationGroups(['Paket', 'Beranda', 'Konten', 'Profil'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
