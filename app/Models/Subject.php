<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasFactory;

    /**
     * Kelompok mata pelajaran pada rapot Kuttab (key => label).
     * Urutan array = urutan tampil pada rapot.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'muatan_khusus' => 'Muatan Khusus',
        'tsaqofah' => 'Tsaqofah',
        'murofaqot' => 'Murofaqot',
        'quran' => 'Qur\'an',
    ];

    protected $fillable = [
        'name',
        'category',
        'description',
        'sort_order',
    ];

    /**
     * Urutkan sesuai kelompok kategori lalu sort_order lalu nama.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function getCategoryLabelAttribute(): ?string
    {
        return self::CATEGORIES[$this->category] ?? null;
    }

    /**
     * Materi belajar pada mata pelajaran ini.
     */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    /**
     * Tugas pada mata pelajaran ini.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * Jadwal pada mata pelajaran ini.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * RPK (rencana pembelajaran) pada mata pelajaran ini.
     */
    public function rpks(): HasMany
    {
        return $this->hasMany(Rpk::class);
    }
}
