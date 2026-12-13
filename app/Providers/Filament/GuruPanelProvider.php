<?php

namespace App\Providers\Filament;

use App\Filament\Guru\Widgets\GuruStatsOverview;
use App\Filament\Pages\DaftarHadir;
use App\Filament\Pages\DeskripsiNilai;
use App\Filament\Pages\NilaiMidQuran;
use App\Filament\Resources\MaterialResource;
use App\Filament\Resources\ReportCardResource;
use App\Filament\Resources\RpkResource;
use App\Filament\Resources\ScheduleResource;
use App\Filament\Resources\ScoreSheetResource;
use App\Filament\Resources\StudentResource;
use App\Filament\Resources\TahfidzReportResource;
use App\Filament\Resources\TahsinReportResource;
use App\Filament\Resources\TeacherAttendanceResource;
use App\Filament\Widgets\PengumumanTerbaru;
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

class GuruPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('guru')
            ->path('guru')
            ->login()
            ->brandName('Portal Guru')
            ->brandLogo(asset('logo.png'))
            // Logo berbingkai abu sehingga tetap terbaca di mode gelap.
            ->darkModeBrandLogo(asset('logo-dark.png'))
            ->brandLogoHeight('3rem')
            ->favicon(asset('favicon.png'), 'image/png')
            ->colors([
                'primary' => Color::Emerald,
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->resources([
                ScheduleResource::class,
                MaterialResource::class,
                RpkResource::class,
                StudentResource::class,
                ScoreSheetResource::class,
                ReportCardResource::class,
                TahsinReportResource::class,
                TahfidzReportResource::class,
                TeacherAttendanceResource::class,
            ])
            ->pages([
                Pages\Dashboard::class,
                DaftarHadir::class,
                NilaiMidQuran::class,
                DeskripsiNilai::class,
            ])
            ->navigationItems([
                NavigationItem::make('Rapot Quran')
                    ->url(fn (): string => route('rapot-quran.index'))
                    ->icon('heroicon-o-book-open')
                    ->group('Rapot')
                    ->sort(5),
                NavigationItem::make('Leger Akademik')
                    ->url(fn (): string => route('rapot-akademik.leger'))
                    ->icon('heroicon-o-table-cells')
                    ->group('Rapot')
                    ->sort(6),
            ])
            ->widgets([
                GuruStatsOverview::class,
                // Portal ini mendaftarkan widgetnya satu per satu (tanpa
                // discoverWidgets), jadi pengumuman harus disebut di sini agar
                // yang bersasaran "Semua" atau "Guru" sampai ke dashboard guru.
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
