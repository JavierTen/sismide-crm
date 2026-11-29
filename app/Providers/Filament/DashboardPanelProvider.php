<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Althinect\FilamentSpatieRolesPermissions\FilamentSpatieRolesPermissionsPlugin;

class DashboardPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('dashboard')
            ->path('dashboard')
            ->login()
            ->brandName('Ruta D')
            ->brandLogo(asset('img/logo.png'))
            ->brandLogoHeight('100%')
            ->favicon(asset('favicon.png'))
            ->colors([
                'primary' => Color::Blue,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                //Widgets\AccountWidget::class,
                //Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            //->plugin(FilamentSpatieRolesPermissionsPlugin::make())
            ->authMiddleware([
                Authenticate::class,
                \App\Http\Middleware\TrackPageVisits::class,
            ])
            // Persistente para que también cuenten las interacciones Livewire,
            // no solo las cargas de página completas.
            ->authMiddleware([
                \App\Http\Middleware\TrackLoginActivity::class,
            ], isPersistent: true)
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => auth()->user()?->can('viewAllYears')
                    ? Blade::render('@livewire(\'year-switcher\')')
                    : '',
            )
            // Campos de texto con sugerencias (datalist): sin la flecha que pone el navegador;
            // las sugerencias siguen saliendo al hacer clic o al escribir.
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): string => '<style>input[list]::-webkit-calendar-picker-indicator{display:none !important;}</style>',
            )
            // Aviso con el avance de "Descargar Evidencias".
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => \App\Support\EvidenceZips::canDownload()
                    ? view('filament.evidence-zip-toast')->render()
                    : '',
            )
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Parametros')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Información general')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Actores')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Ferias')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Capacitaciones')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Evaluaciones')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Reportes')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Módulo de Compras')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Gestión Tipos')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('Roles y Permisos')
                    ->collapsible(),
                NavigationGroup::make()
                    ->label('CRM')
                    ->icon('heroicon-o-building-office')
                    ->collapsible(),

            ]);
    }
}
