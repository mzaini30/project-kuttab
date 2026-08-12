<?php

namespace App\Providers\Filament;

use App\Filament\Ortu\Widgets\OrtuChildrenBills;
use App\Filament\Ortu\Widgets\OrtuStatsOverview;
use App\Filament\Resources\BillResource;
use App\Filament\Resources\ReportCardResource;
use App\Filament\Resources\ScheduleResource;
use App\Filament\Resources\TahfidzReportResource;
use App\Filament\Resources\TahsinReportResource;
use App\Filament\Widgets\PengumumanTerbaru;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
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

class OrtuPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('ortu')
            ->path('ortu')
            ->login()
            ->brandName('Portal Orang Tua')
            ->brandLogo(asset('logo.png'))
            // Varian teks terang agar wordmark tetap terbaca di mode gelap.
            ->darkModeBrandLogo(asset('logo-dark.png'))
            ->brandLogoHeight('3rem')
            ->favicon(asset('favicon.png'), 'image/png')
            ->colors([
                'primary' => Color::Amber,
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->resources([
                ScheduleResource::class,
                BillResource::class,
                ReportCardResource::class,
                TahsinReportResource::class,
                TahfidzReportResource::class,
            ])
            ->pages([
                Pages\Dashboard::class,
            ])
            ->widgets([
                OrtuStatsOverview::class,
                OrtuChildrenBills::class,
                // Sama seperti Portal Guru: didaftarkan manual agar pengumuman
                // bersasaran "Semua" atau "Orang Tua" sampai ke dashboard wali.
                PengumumanTerbaru::class,
                Widgets\AccountWidget::class,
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
