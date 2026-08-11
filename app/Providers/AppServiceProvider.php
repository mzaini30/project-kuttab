<?php

namespace App\Providers;

use App\Services\AccessControl;
use App\Services\FosterReminderService;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Singleton supaya izin satu peran cukup diambil sekali per request —
        // sidebar memanggil canAccess() untuk tiap menu.
        $this->app->singleton(AccessControl::class);

        // Sama alasannya: badge sidebar Reminder Wali Asuh dirender di setiap
        // halaman panel admin, dan halamannya sendiri menanyakan daftar yang
        // sama tiga kali. Tanpa singleton, memoisasi di dalamnya tidak terpakai.
        $this->app->singleton(FosterReminderService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama hari & bulan pada rapot, jurnal, dan aplikasi guru harus
        // berbahasa Indonesia. Yang diubah hanya locale Carbon — bukan locale
        // aplikasi — supaya pesan bawaan Laravel dan antarmuka Filament tidak
        // ikut berpindah bahasa.
        //
        // Terjemahan tanggal dibawa Carbon sendiri, tidak lewat ekstensi intl,
        // jadi tetap jalan di produksi.
        Carbon::setLocale('id');

        // Carbon mengikuti locale aplikasi, dan Filament menyetel ulang locale
        // saat panelnya di-boot — tanpa pengait ini, tanggal di halaman panel
        // kembali berbahasa Inggris sementara di halaman lain tetap Indonesia.
        Event::listen(LocaleUpdated::class, fn () => Carbon::setLocale('id'));
    }
}
