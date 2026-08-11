<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ikatan "wali asuh menanggung santri" — satu baris = satu santri penerima
 * untuk satu wali asuh, dengan nominal dan siklus pembiayaannya sendiri.
 */
class FosterSponsorship extends Model
{
    use HasFactory;

    protected $fillable = [
        'foster_guardian_id',
        'student_id',
        'amount',
        'cycle',
        'due_day',
        'start_date',
        'end_date',
        'status',
        'notes',
        'last_reminder_at',
        'reminder_count',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'last_reminder_at' => 'datetime',
        ];
    }

    public function fosterGuardian(): BelongsTo
    {
        return $this->belongsTo(FosterGuardian::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(FosterContribution::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    /**
     * Masih berjalan pada tanggal tertentu (default hari ini).
     */
    public function isRunningOn(?Carbon $date = null): bool
    {
        $date = ($date ?? Carbon::today())->startOfDay();

        if ($this->status !== 'aktif' || ! $this->start_date) {
            return false;
        }

        if ($this->start_date->startOfDay()->gt($date)) {
            return false;
        }

        return $this->end_date === null || $this->end_date->startOfDay()->gte($date);
    }

    /**
     * Kunci periode siklus berjalan — dipakai untuk mencocokkan setoran
     * dengan siklus yang sedang ditagih.
     *
     * bulanan "2026-08" · semester "2026-S1" · tahunan "2026" · insidental "insidental"
     */
    public function periodFor(?Carbon $date = null): string
    {
        $date = $date ?? Carbon::today();

        return match ($this->cycle) {
            'bulanan' => $date->format('Y-m'),
            // Semester Ganjil (S1) Juli–Desember, Genap (S2) Januari–Juni,
            // mengikuti konvensi semester di modul akademik.
            'semester' => $date->year.($date->month >= 7 ? '-S1' : '-S2'),
            'tahunan' => (string) $date->year,
            default => 'insidental',
        };
    }

    /**
     * Jatuh tempo siklus berjalan. Null untuk siklus insidental —
     * yang memang tidak punya jadwal dan hanya direminder manual.
     */
    public function dueDateFor(?Carbon $date = null): ?Carbon
    {
        $date = $date ?? Carbon::today();

        $month = match ($this->cycle) {
            'bulanan' => $date->month,
            'semester' => $date->month >= 7 ? 7 : 1,
            'tahunan' => $this->start_date?->month ?? 1,
            default => null,
        };

        if ($month === null) {
            return null;
        }

        $anchor = Carbon::create($date->year, $month, 1)->startOfDay();

        return $anchor->setDay(min($this->due_day ?: 10, $anchor->daysInMonth));
    }

    /**
     * Total setoran yang sudah masuk untuk siklus berjalan.
     */
    public function paidInPeriod(?Carbon $date = null): int
    {
        $period = $this->periodFor($date);

        // Pakai relasi yang sudah di-eager-load (reminder massal) agar tidak
        // menembak satu query SUM per baris.
        if ($this->relationLoaded('contributions')) {
            return (int) $this->contributions->where('period', $period)->sum('amount');
        }

        return (int) $this->contributions()->where('period', $period)->sum('amount');
    }

    /**
     * Sisa yang belum disetor pada siklus berjalan (0 bila sudah lunas/lebih).
     */
    public function outstandingInPeriod(?Carbon $date = null): int
    {
        return max(0, (int) $this->amount - $this->paidInPeriod($date));
    }

    /**
     * Label periode yang enak dibaca di tabel/pesan WA.
     */
    public function periodLabel(?Carbon $date = null): string
    {
        $period = $this->periodFor($date);

        return match ($this->cycle) {
            'bulanan' => Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y'),
            'semester' => str_contains($period, 'S1')
                ? 'Semester Ganjil '.substr($period, 0, 4)
                : 'Semester Genap '.substr($period, 0, 4),
            'tahunan' => 'Tahun '.$period,
            default => 'Insidental',
        };
    }

    /** @return array<string, string> */
    public static function cycleOptions(): array
    {
        return [
            'bulanan' => 'Bulanan',
            'semester' => 'Per Semester',
            'tahunan' => 'Tahunan',
            'insidental' => 'Insidental',
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'aktif' => 'Aktif',
            'tertunda' => 'Tertunda',
            'selesai' => 'Selesai',
        ];
    }
}
