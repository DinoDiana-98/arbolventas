<?php

namespace App\Providers\Filament;

use App\Filament\Pages\ArbolDeVentas;
use Filament\Auth\Pages\Login;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class Admin1PanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin1')
            ->path('')
            ->homeUrl(fn (): string => ArbolDeVentas::getUrl())

            ->brandLogo(asset('images/logo-light.png'))
            ->brandLogoHeight('3.5rem')
            ->brandName('INMOSOFT')

            ->sidebarCollapsibleOnDesktop()
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): string => Blade::render('@vite("resources/css/app.css")'),
            )
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (): string => Blade::render('<x-interfaz.indicador-de-carga global mensaje="Cargando pantalla…" />'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): string => Blade::render('
                    <div class="flex items-center gap-1 px-2 text-xs font-semibold text-gray-600 dark:text-gray-300">
                        <span class="hidden sm:inline">Tema</span>
                        <x-filament-panels::theme-switcher />
                    </div>
                '),
            )
            ->login(
                app()->environment(['local', 'testing']) ? null : Login::class,
            )
            ->maxContentWidth('full')
            ->colors([
                // Colores primarios Inmosoft
                'primary' => Color::hex('#09096D'),  // Azul Inmosoft

                // Colores secundarios Inmosoft
                'secondary' => Color::hex('#04045C'), // Azul oscuro Inmosoft

                // Colores de estado con paleta Inmosoft
                'success' => Color::hex('#36B96B'),
                'danger' => Color::hex('#DC2626'),    // Rojo estándar
                'warning' => Color::hex('#F06404'),
                'info' => Color::hex('#38BDF8'),

                // Grises con tonos Inmosoft
                'gray' => Color::hex('#64748B'),

                // Colores adicionales Inmosoft
                'crema' => Color::hex('#04045C'),     // Crema Inmosoft
                'azul-oscuro' => Color::hex('#04045C'), // Azul oscuro Inmosoft
            ])

            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                FilamentInfoWidget::class,
            ])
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
            ->authMiddleware(
                app()->environment(['local', 'testing']) ? [] : [Authenticate::class],
            );
    }
}
