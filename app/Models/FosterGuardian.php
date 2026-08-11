<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Wali asuh GOTAPS — donatur yang menanggung biaya santri.
 * Berbeda dari {@see Guardian} yang merupakan orang tua/wali kandung santri.
 */
class FosterGuardian extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'phone',
        'email',
        'city',
        'address',
        'pledge_amount',
        'pledge_cycle',
        'status',
        'is_anonymous',
        'joined_at',
        'notes',
        'user_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
            'is_anonymous' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sponsorships(): HasMany
    {
        return $this->hasMany(FosterSponsorship::class);
    }

    /**
     * Santri yang ditanggung wali asuh ini.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'foster_sponsorships')
            ->withPivot(['amount', 'cycle', 'status', 'start_date', 'end_date'])
            ->withTimestamps();
    }

    /**
     * Seluruh setoran wali asuh ini, lintas santri yang ditanggungnya.
     */
    public function contributions(): HasManyThrough
    {
        return $this->hasManyThrough(FosterContribution::class, FosterSponsorship::class);
    }

    /**
     * Nama untuk laporan yang bisa dibagikan — wali asuh anonim disamarkan.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->is_anonymous ? 'Hamba Allah' : $this->name;
    }

    /**
     * Kode urut berikutnya, mis. WA-0007.
     */
    public static function nextCode(): string
    {
        return 'WA-'.str_pad((string) (static::max('id') + 1), 4, '0', STR_PAD_LEFT);
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        return [
            'individu' => 'Individu',
            'lembaga' => 'Lembaga',
            'perusahaan' => 'Perusahaan',
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'aktif' => 'Aktif',
            'nonaktif' => 'Nonaktif',
        ];
    }
}
