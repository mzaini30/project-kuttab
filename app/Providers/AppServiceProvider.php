<?php

namespace App\Providers;

use App\Services\AccessControl;
use App\Services\FosterReminderService;
use Filament\Forms\Components\FileUpload;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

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
        // Ekstensi ditentukan dari isi, bukan nama dari pengguna (mis. foto.php).
        FileUpload::configureUsing(function (FileUpload $upload): void {
            $upload->getUploadedFileNameForStorageUsing(
                fn (TemporaryUploadedFile $file): string => Str::ulid().'.'.($file->guessExtension() ?: 'bin')
            );
        }, isImportant: true);

        RateLimiter::for('api-login', function (Request $request): array {
            $email = $request->input('email');
            $identity = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinutes(15, 20)->by('api-login-ip:'.$request->ip()),
                Limit::perMinutes(15, 5)->by('api-login-account:'.hash('sha256', $identity.'|'.$request->ip())),
            ];
        });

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
