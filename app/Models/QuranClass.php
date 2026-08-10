<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Halaqah Qur'an (Rombel Kelas Qur'an) — pengelompokan tahsin/tahfidz.
 *
 * Terpisah dari {@see Rombel} yang mengurus kelas akademik.
 */
class QuranClass extends Model
{
    use HasFactory;

    protected $fillable = [
        'campus_id',
        'academic_year',
        'stage',
        'level',
        'name',
        'teacher_id',
        'schedule_note',
        'created_by',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Guru Qur'an pengampu halaqah.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'quran_class_student')
            ->withPivot('roll_number')
            ->withTimestamps()
            ->orderByPivot('roll_number');
    }

    public function monthlyTargets(): HasMany
    {
        return $this->hasMany(MonthlyTarget::class);
    }

    /**
     * Label lengkap untuk pilihan dan judul cetak, mis.
     * "Halaqah Abu Bakar — Tahfidz Juz 30".
     */
    public function getFullNameAttribute(): string
    {
        $suffix = trim((self::stageOptions()[$this->stage] ?? '').' '.$this->level);

        return $suffix === '' ? $this->name : "{$this->name} — {$suffix}";
    }

    /**
     * Penekanan halaqah, sekadar keterangan.
     *
     * Bukan penentu: berkas "Laporan Capaian Kelas Qur'an" menunjukkan satu
     * halaqah melacak tahsin dan tahfidz sekaligus untuk tiap santrinya, jadi
     * kolom ini tidak boleh memaksa memilih salah satu.
     *
     * @return array<string, string>
     */
    public static function stageOptions(): array
    {
        return [
            'tahsin' => 'Tahsin',
            'tahfidz' => 'Tahfidz',
        ];
    }
}
