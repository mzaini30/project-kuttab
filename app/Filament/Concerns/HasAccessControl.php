<?php

namespace App\Filament\Concerns;

use App\Services\AccessControl;

/**
 * Menyambungkan resource/halaman Filament ke Hak Akses per peran.
 *
 * `canAccess()` adalah satu-satunya kait yang dipakai Filament untuk dua hal
 * sekaligus: menampilkan item di sidebar dan mengizinkan halamannya dibuka.
 * Menimpanya di sini berarti menu yang tidak dicentang benar-benar tertutup,
 * bukan sekadar disembunyikan dari tampilan.
 *
 * Slug resource/halaman dipakai apa adanya sebagai kunci izin, sehingga menu
 * baru tidak perlu didaftarkan ke mana-mana.
 */
trait HasAccessControl
{
    public static function canAccess(): bool
    {
        return app(AccessControl::class)->allows(static::getSlug());
    }
}
