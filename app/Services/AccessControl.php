<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;

/**
 * Penegak Hak Akses menu panel admin.
 *
 * Ruang lingkupnya sengaja dibatasi pada panel admin saja. Portal guru dan
 * portal orang tua sudah punya daftar menunya sendiri di panel provider
 * masing-masing plus penyaringan data per pengguna, jadi tidak ikut disentuh —
 * sekaligus menutup kemungkinan guru atau wali kehilangan akses gara-gara
 * peran mereka belum sempat dicentangkan izinnya.
 *
 * Super admin selalu lolos tanpa membaca tabel izin sama sekali, supaya
 * pengelola mustahil mengunci dirinya sendiri dari sistem.
 */
class AccessControl
{
    /** @var array<string, array<int, string>> */
    protected array $cache = [];

    /**
     * Bolehkah pengguna yang sedang login membuka menu ini?
     */
    public function allows(string $permission, ?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $role = $user->roleModel();

        // Peran yang tidak terdaftar di tabel roles tidak punya dasar apa pun
        // untuk diberi izin. canAccessPanel() memang sudah menolaknya di pintu
        // panel, tapi penjagaan itu ada di berkas lain — di sini ditutup sendiri
        // supaya tidak ada jalur yang menganggapnya berizin penuh.
        if (! $role) {
            return false;
        }

        // Yang diatur Hak Akses hanya menu di dalam panel admin, jadi
        // penyaringan ditentukan oleh peran penggunanya — bukan oleh panel yang
        // sedang aktif. Guru dan wali sudah dijegal di pintu panel admin lewat
        // canAccessPanel(), dan canAccess() sendiri kerap dipanggil di luar
        // konteks panel (portal guru, perintah terjadwal, pengujian) yang akan
        // jatuh ke panel bawaan dan salah menolak mereka.
        if ($role->panel !== 'admin') {
            return true;
        }

        return in_array($permission, $this->permissionsFor($user->role), true);
    }

    /**
     * Apakah pengguna ini benar-benar dititipi menu panel admin tersebut?
     *
     * Berbeda dari {@see allows()}, peran di luar panel admin — guru dan wali —
     * tidak diloloskan begitu saja di sini. Dipakai tempat yang menanyakan
     * "boleh melihat data milik siapa pun", misalnya cetak PDF lintas rombel:
     * kelonggaran allows() di sana justru akan membuka lembar guru lain.
     */
    public function grantsAdminMenu(string $permission, ?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->roleModel()?->panel !== 'admin') {
            return false;
        }

        return in_array($permission, $this->permissionsFor($user->role), true);
    }

    /**
     * Pengguna yang panel adminnya hanya berisi dashboard — tidak satu pun
     * menu boleh dibuka.
     *
     * Dipakai widget agar dashboard peran seperti Kepala Kuttab berisi persis
     * yang diminta poin 1 spesifikasi, tanpa grafik operasional yang bukan
     * bagiannya.
     */
    public function isDashboardOnly(?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user || $user->isSuperAdmin()) {
            return false;
        }

        if ($user->roleModel()?->panel !== 'admin') {
            return false;
        }

        return $this->permissionsFor($user->role) === [];
    }

    /**
     * Izin milik satu peran, di-cache selama satu request agar tiap menu
     * pada sidebar tidak menembak query sendiri-sendiri.
     *
     * @return array<int, string>
     */
    public function permissionsFor(?string $roleKey): array
    {
        if (blank($roleKey)) {
            return [];
        }

        return $this->cache[$roleKey] ??= Role::query()
            ->where('key', $roleKey)
            ->first()
            ?->permissionKeys() ?? [];
    }

    public function forget(): void
    {
        $this->cache = [];
    }

    /**
     * Daftar menu panel admin yang bisa dicentang, dikelompokkan menurut grup
     * navigasinya.
     *
     * Diambil langsung dari resource & halaman yang terdaftar, sehingga menu
     * baru otomatis muncul di layar Hak Akses tanpa perlu didaftarkan ulang.
     *
     * @return array<string, array<string, string>> [grup => [slug => label]]
     */
    public function catalog(): array
    {
        $panel = Filament::getPanel('admin');
        $catalog = [];

        foreach ($panel->getResources() as $resource) {
            $group = $resource::getNavigationGroup() ?? 'Lainnya';
            $catalog[$group][$resource::getSlug()] = $resource::getPluralModelLabel();
        }

        foreach ($panel->getPages() as $page) {
            // Dashboard tidak pernah dibatasi — tanpa itu panel jadi buntu.
            if ($page::getSlug() === '') {
                continue;
            }

            $group = $page::getNavigationGroup() ?? 'Lainnya';
            $catalog[$group][$page::getSlug()] = $page::getNavigationLabel();
        }

        ksort($catalog);

        foreach ($catalog as &$items) {
            asort($items);
        }

        return $catalog;
    }

    /**
     * Seluruh slug yang dikenal sistem — dipakai untuk tombol "centang semua".
     *
     * @return array<int, string>
     */
    public function allPermissions(): array
    {
        $groups = array_map('array_keys', array_values($this->catalog()));

        return $groups === [] ? [] : array_merge(...$groups);
    }
}
