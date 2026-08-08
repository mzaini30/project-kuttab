<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Peran pengguna beserta menu panel admin yang boleh dibukanya.
 */
class Role extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'key',
        'name',
        'description',
        'panel',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    /**
     * Pengguna yang memakai peran ini. `users.role` menyimpan key, bukan id.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'key');
    }

    public function isSuperAdmin(): bool
    {
        return $this->key === 'super_admin';
    }

    /**
     * @return array<int, string>
     */
    public function permissionKeys(): array
    {
        return $this->permissions()->pluck('permission')->all();
    }

    /**
     * Ganti seluruh izin peran ini dengan daftar baru.
     *
     * @param  array<int, string>  $permissions
     */
    public function syncPermissions(array $permissions): void
    {
        $permissions = array_values(array_unique(array_filter($permissions)));

        $this->permissions()->whereNotIn('permission', $permissions)->delete();

        $existing = $this->permissions()->pluck('permission')->all();

        foreach (array_diff($permissions, $existing) as $permission) {
            $this->permissions()->create(['permission' => $permission]);
        }
    }

    /** @return array<string, string> */
    public static function panelOptions(): array
    {
        return [
            'admin' => 'Panel Admin (/admin)',
            'guru' => 'Portal Guru (/guru)',
            'ortu' => 'Portal Orang Tua (/ortu)',
        ];
    }

    /**
     * Pilihan peran untuk form pengguna.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return static::query()->orderBy('name')->pluck('name', 'key')->all();
    }
}
