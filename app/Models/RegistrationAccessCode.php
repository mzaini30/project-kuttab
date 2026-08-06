<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RegistrationAccessCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'calon_nama',
        'calon_wa',
        'note',
        'status',
        'used_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
            'expires_at' => 'date',
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'aktif' => 'Aktif',
            'terpakai' => 'Terpakai',
            'nonaktif' => 'Nonaktif',
        ];
    }

    /**
     * Kode belum kedaluwarsa dan masih boleh dipakai membuka formulir.
     */
    public function isUsable(): bool
    {
        if ($this->status !== 'aktif') {
            return false;
        }

        return ! $this->expires_at || ! $this->expires_at->isPast();
    }

    /**
     * Kode acak yang belum pernah dipakai — mudah diketik & dibacakan lewat WA.
     */
    public static function generateUniqueCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(StudentRegistration::class);
    }
}
