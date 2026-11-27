<?php

namespace App\Providers\Filament;

use App\Filament\Pages\ComboLibreSettings;
use App\Filament\Pages\LegalSettings;
use App\Filament\Pages\PaymentSettings;
use App\Filament\Pages\PreparationSettings;
use App\Filament\Pages\QuizHomeSettings;
use App\Filament\Pages\QuizStatsPage;
use App\Filament\Pages\SalesReportPage;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\LowStockTable;
use App\Filament\Widgets\StoreStats;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName("D'esencia · Panel")
            // Logo: frasco (public/img/logo-icono.png) + nombre, en el menú lateral y en el inicio de sesión
            ->brandLogo(fn () => new HtmlString(
                '<span style="display:inline-flex;align-items:center;gap:.6rem;font-weight:600;font-size:1.1rem">'
                .'<img src="'.asset('img/logo-icono.png').'?v=2" alt="" style="height:2.25rem;width:2.25rem;border-radius:.5rem">'
                ."D'esencia · Panel</span>"
            ))
            ->brandLogoHeight('2.25rem')
            // Dirección relativa: el panel se arma antes de saber si la visita llegó por https
            ->favicon('/favicon-32.png?v=2')
            ->colors(['primary' => Color::Amber])
            // Campanita de avisos (pedidos nuevos); revisa cada 30 segundos
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->navigationGroups(['Ventas', 'Atención al cliente', 'Catálogo', 'Inventario', 'Sitio web'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->pages([Dashboard::class, SalesReportPage::class, ComboLibreSettings::class, PaymentSettings::class, QuizStatsPage::class, QuizHomeSettings::class, PreparationSettings::class, LegalSettings::class])
            ->widgets([StoreStats::class, LatestOrders::class, LowStockTable::class])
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
            ->authMiddleware([Authenticate::class]);
    }
}
