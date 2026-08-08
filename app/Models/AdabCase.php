<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu berkas pembinaan adab santri di Klinik Adab.
 */
class AdabCase extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'category',
        'finding',
        'plan',
        'coach_id',
        'reported_by',
        'status',
        'started_on',
        'resolved_on',
        'outcome',
    ];

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'resolved_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AdabSession::class);
    }

    /**
     * Kasus yang belum ditutup — yang perlu perhatian pembina.
     */
    public function scopeBerjalan(Builder $query): Builder
    {
        return $query->whereIn('status', ['dalam_pembinaan', 'dipantau']);
    }

    public function isResolved(): bool
    {
        return $this->status === 'tuntas';
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return [
            'adab_ibadah' => 'Adab Ibadah',
            'adab_belajar' => 'Adab Belajar',
            'adab_bicara' => 'Adab Bicara',
            'adab_makan' => 'Adab Makan & Minum',
            'adab_berpakaian' => 'Adab Berpakaian',
            'adab_bergaul' => 'Adab Bergaul',
            'lainnya' => 'Lainnya',
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'dalam_pembinaan' => 'Dalam Pembinaan',
            'dipantau' => 'Dipantau',
            'tuntas' => 'Tuntas',
        ];
    }
}
