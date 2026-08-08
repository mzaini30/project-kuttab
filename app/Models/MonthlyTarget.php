<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Target Bulanan satu halaqah Qur'an.
 */
class MonthlyTarget extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    public const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    protected $fillable = [
        'quran_class_id',
        'year',
        'month',
        'target',
        'notes',
        'created_by',
    ];

    public function quranClass(): BelongsTo
    {
        return $this->belongsTo(QuranClass::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(MonthlyTargetStudent::class);
    }

    /**
     * Siapkan baris capaian untuk santri halaqah yang belum punya baris.
     *
     * Dipanggil dari tombol di panel; aman diulang karena hanya menambah
     * yang belum ada.
     *
     * @return int jumlah baris baru
     */
    public function prepareAchievements(): int
    {
        $existing = $this->achievements()->pluck('student_id')->all();

        $missing = $this->quranClass?->students()
            ->whereNotIn('students.id', $existing)
            ->pluck('students.id')
            ->all() ?? [];

        foreach ($missing as $studentId) {
            $this->achievements()->create([
                'student_id' => $studentId,
                'status' => 'belum',
            ]);
        }

        return count($missing);
    }

    public function getPeriodLabelAttribute(): string
    {
        return (self::MONTHS[$this->month] ?? $this->month).' '.$this->year;
    }

    /** @return array<int, string> */
    public static function monthOptions(): array
    {
        return self::MONTHS;
    }
}
