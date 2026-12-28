<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Tablero;
use App\Http\Controllers\GuiaObservacionController;
use App\Http\Controllers\ListaAsistenciaController;
use App\Http\Controllers\PresentacionController;
use App\Http\Controllers\ReporteAvancesController;
use App\Http\Controllers\SeguimientoDocumentoController;
use App\Models\Apariencia;
use App\Support\Iniciales;
use App\Support\Paleta;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** Panel /admin: colores y logotipo de Apariencia, menú, rutas imprimibles y middleware. */
class AdminPanelProvider extends PanelProvider
{
    /** Colores de Apariencia que usa public/css/sefe.css para barra, menú, botones, textos y fondo. */
    private static function variables(): string
    {
        $c = Apariencia::colores();
        $variables = [
            '--sf-menu' => $c['menu'], '--sf-menu-texto' => $c['menu_texto'], '--sf-acento' => $c['acento'], '--sf-fondo' => $c['fondo'],
            '--sf-boton' => $c['boton'], '--sf-boton-texto' => $c['boton_texto'], '--sf-encabezado' => $c['encabezado'],
            // Con letra clara en el menú, el logotipo también va en blanco
            '--sf-logo-filtro' => Apariencia::luminancia($c['menu_texto']) > 0.5 ? 'brightness(0) invert(1)' : 'none',
        ];
        $claro = ['--gray-950' => $c['texto']];
        if ($c['alto_contraste']) {
            // Recorre los grises dos tonos hacia el oscuro: descripciones y ayudas dejan de verse deslavadas
            $claro += ['--gray-400' => Color::Stone[600], '--gray-500' => Color::Stone[700], '--gray-600' => Color::Stone[800], '--gray-700' => Color::Stone[900]];
        }
        $css = fn (array $v): string => implode(';', array_map(fn (string $k, string $valor): string => $k.':'.$valor, array_keys($v), $v));

        return '<style>:root{'.e($css($variables)).'}html:not(.dark){'.e($css($claro)).'}</style>';
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors(fn (): array => [
                'primary' => Paleta::desde(Apariencia::colores()['primario']),
                'acento' => Paleta::desde(Apariencia::colores()['acento']),
                'gray' => Color::Stone,
                'info' => Color::Sky,
                ...Apariencia::paletasDeEstado(),
            ])
            ->brandName('Seguimiento a la Formación')
            ->brandLogo(fn (): string => Apariencia::identidad()['logo'])
            ->brandLogoHeight('2.75rem')
            ->favicon(fn (): string => Apariencia::identidad()['icono'])
            ->defaultAvatarProvider(Iniciales::class)
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Programa anual'),
                NavigationGroup::make('Operación'),
                NavigationGroup::make('RAF'),
                NavigationGroup::make('Administración')->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Tablero::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '<link rel="stylesheet" href="'.asset('css/sefe.css').'?v='.filemtime(public_path('css/sefe.css')).'">'.self::variables())
            ->authenticatedRoutes(function (): void {
                Route::get('/eventos/{evento}/lista-asistencia', ListaAsistenciaController::class)->name('lista-asistencia');
                Route::get('/balance/presentar', PresentacionController::class)->name('presentar-balance');
                Route::get('/reporte-de-avances/{reporte}/imprimir', ReporteAvancesController::class)->name('imprimir-reporte-avances');
                Route::get('/guia-de-observacion/{seguimiento?}', GuiaObservacionController::class)->name('guia-observacion');
                Route::get('/seguimiento/{seguimiento}/formato', SeguimientoDocumentoController::class)->name('seguimiento-documento');
            })
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
