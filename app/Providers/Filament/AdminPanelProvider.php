<?php

namespace App\Providers\Filament;

use App\Filament\Pages\DaftarHadir;
use App\Filament\Pages\ReminderWaliAsuh;
use App\Services\AccessControl;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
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
            ->brandName('Homeschooling Admin')
            ->brandLogo(asset('logo.png'))
            // Logo berbingkai abu sehingga tetap terbaca di mode gelap.
            ->darkModeBrandLogo(asset('logo-dark.png'))
            ->brandLogoHeight('3rem')
            ->favicon(asset('favicon.png'), 'image/png')
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
                DaftarHadir::class,
                ReminderWaliAsuh::class,
            ])
            ->navigationItems([
                NavigationItem::make('Rapot Quran')
                    ->url(fn (): string => route('rapot-quran.index'))
                    ->icon('heroicon-o-book-open')
                    ->group('Rapot')
                    ->sort(5)
                    ->visible(fn (): bool => app(AccessControl::class)->allows('tahsin-reports')
                        || app(AccessControl::class)->allows('tahfidz-reports')),
                NavigationItem::make('Leger Akademik')
                    ->url(fn (): string => route('rapot-akademik.leger'))
                    ->icon('heroicon-o-table-cells')
                    ->group('Rapot')
                    ->sort(6),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                // FilamentInfoWidget sengaja tidak dipasang: isinya versi &
                // tautan dokumentasi Filament, tidak ada gunanya bagi pengelola
                // kuttab dan mengganggu dashboard Kepala Kuttab.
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
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
