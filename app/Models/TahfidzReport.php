<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahfidzReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'semester',
        'academic_year',
        'total_juz',
        'juziyah',
        'target',
        'achievement',
        'status',
        'note',
        'created_by',
        'quran_coordinator_id',
        'examiner_id',
        'juziyah_examiners',
    ];

    /** @var array<string, string> Status capaian target hafalan. */
    public const STATUSES = [
        'belum'      => 'Belum Tercapai',
        'tercapai'   => 'Tercapai',
        'terlampaui' => 'Terlampaui',
    ];

    protected function casts(): array
    {
        return [
            'total_juz' => 'decimal:2',
            'juziyah_examiners' => 'array',
        ];
    }

    /**
     * Ambil ID penguji juziyah khusus untuk nomor juz tertentu (null = default Guru Qur'an).
     */
    public function examinerIdForJuz(int $juz): ?int
    {
        $map = $this->juziyah_examiners;
        if (! is_array($map)) {
            return null;
        }

        $value = $map[(string) $juz] ?? $map[$juz] ?? null;

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Koordinator Qur'an penandatangan.
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quran_coordinator_id');
    }

    /**
     * Guru Penguji (Form Juziyah).
     */
    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TahfidzDetail::class)->orderBy('sort_order');
    }

    public function getStatusLabelAttribute(): ?string
    {
        return self::STATUSES[$this->status] ?? null;
    }

    public function getSemesterLabelAttribute(): string
    {
        return $this->semester == 1 ? 'Ganjil' : 'Genap';
    }
}
