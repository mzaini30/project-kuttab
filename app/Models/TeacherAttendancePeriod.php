<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu periode Jurnal Kehadiran Asatidzah — satu guru, satu siklus 26 s.d. 25.
 *
 * Seluruh angka rekap dihitung dari baris harian, tidak pernah disimpan.
 */
class TeacherAttendancePeriod extends Model
{
    use HasFactory;

    /** Tanggal mulainya siklus tiap bulan. */
    public const CYCLE_START_DAY = 26;

    protected $fillable = [
        'user_id',
        'period_start',
        'period_end',
        'notes',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(TeacherAttendanceDay::class)->orderBy('worked_on');
    }

    /**
     * Batas siklus yang memuat tanggal tertentu.
     *
     * Siklus berjalan dari tanggal 26 sampai 25 bulan berikutnya, jadi tanggal
     * 1–25 masih milik siklus yang dimulai bulan sebelumnya.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function boundsFor(Carbon $date): array
    {
        $start = $date->copy()->startOfDay();

        $start = $start->day >= self::CYCLE_START_DAY
            ? $start->setDay(self::CYCLE_START_DAY)
            : $start->subMonthNoOverflow()->setDay(self::CYCLE_START_DAY);

        return [$start, $start->copy()->addMonthNoOverflow()->setDay(self::CYCLE_START_DAY - 1)];
    }

    /**
     * Periode milik guru yang memuat tanggal tersebut, dibuat bila belum ada.
     */
    public static function forDate(User $user, Carbon $date): self
    {
        [$start, $end] = self::boundsFor($date);

        // Kolom bertipe date disimpan Eloquent lengkap dengan jam, sehingga
        // mencocokkannya dengan string "Y-m-d" biasa tidak pernah kena.
        // whereDate menyamakan keduanya, di SQLite maupun MySQL.
        $period = self::query()
            ->where('user_id', $user->id)
            ->whereDate('period_start', $start->toDateString())
            ->first();

        return $period ?? self::create([
            'user_id' => $user->id,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
        ]);
    }

    /**
     * Judul periode seperti pada kop berkas: "26 Juli - 25 Agustus".
     */
    public function getRangeLabelAttribute(): string
    {
        return $this->period_start->translatedFormat('j F')
            .' – '.$this->period_end->translatedFormat('j F');
    }

    public function getTitleAttribute(): string
    {
        return $this->range_label.' '.$this->period_end->format('Y');
    }

    /**
     * Baris rekap pada kaki berkas — seluruhnya pencacahan dari baris harian.
     *
     * @return array{
     *     izin_sakit: int, terlambat: int, hadir: int,
     *     activities: array<string, int>
     * }
     */
    public function recap(): array
    {
        $days = $this->relationLoaded('days') ? $this->days : $this->days()->get();

        $activities = [];

        foreach (TeacherAttendanceDay::activityKeys() as $key) {
            $activities[$key] = $days->filter(
                fn (TeacherAttendanceDay $day): bool => $day->hasActivity($key)
            )->count();
        }

        return [
            'izin_sakit' => $days->whereIn('status', ['sakit', 'izin'])->count(),
            'terlambat' => $days->where('is_late', true)->count(),
            'hadir' => $days->where('status', 'hadir')->count(),
            'activities' => $activities,
        ];
    }
}
