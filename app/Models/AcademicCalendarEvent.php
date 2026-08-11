<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu kegiatan pada Kalender Pendidikan.
 */
class AcademicCalendarEvent extends Model
{
    use HasFactory;

    /** Kategori Kajian dipisahkan sendiri di dashboard, sesuai poin 1 spesifikasi. */
    public const KATEGORI_KAJIAN = 'Kajian';

    protected $fillable = [
        'code',
        'academic_year',
        'name',
        'category',
        'description',
        'person_in_charge',
        'location',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'remind_7',
        'remind_3',
        'remind_1',
        'wa_group',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'remind_7' => 'boolean',
            'remind_3' => 'boolean',
            'remind_1' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function scopeKajian(Builder $query): Builder
    {
        return $query->where('category', self::KATEGORI_KAJIAN);
    }

    public function scopeBukanKajian(Builder $query): Builder
    {
        return $query->where('category', '!=', self::KATEGORI_KAJIAN);
    }

    /**
     * Kegiatan yang belum lewat — termasuk yang sedang berlangsung, sebab
     * tanggal selesainya masih hari ini atau nanti.
     */
    public function scopeMendatang(Builder $query, ?Carbon $from = null): Builder
    {
        return $query->whereDate('end_date', '>=', ($from ?? Carbon::today())->toDateString());
    }

    /**
     * Selisih hari ke tanggal mulai: positif = masih X hari lagi, 0 = hari ini,
     * negatif = sudah berjalan.
     */
    public function daysUntilStart(?Carbon $date = null): int
    {
        $today = ($date ?? Carbon::today())->startOfDay();

        return (int) round(($this->start_date->startOfDay()->timestamp - $today->timestamp) / 86400);
    }

    public function isBerlangsung(?Carbon $date = null): bool
    {
        $today = ($date ?? Carbon::today())->startOfDay();

        return $this->start_date->startOfDay()->lte($today)
            && $this->end_date->startOfDay()->gte($today);
    }

    /**
     * Titik reminder yang jatuh hari ini — mengikuti kolom REMINDER_7_HARI,
     * REMINDER_3_HARI, dan REMINDER_1_HARI pada template.
     *
     * Mengembalikan 7, 3, 1, atau null bila hari ini bukan titik reminder.
     */
    public function reminderDueToday(?Carbon $date = null): ?int
    {
        $selisih = $this->daysUntilStart($date);

        return match (true) {
            $selisih === 7 && $this->remind_7 => 7,
            $selisih === 3 && $this->remind_3 => 3,
            $selisih === 1 && $this->remind_1 => 1,
            default => null,
        };
    }

    /**
     * Rentang tanggal yang enak dibaca, mis. "24 – 28 Agustus 2026".
     */
    public function getDateLabelAttribute(): string
    {
        if ($this->start_date->isSameDay($this->end_date)) {
            return $this->start_date->translatedFormat('j F Y');
        }

        if ($this->start_date->isSameMonth($this->end_date)) {
            return $this->start_date->translatedFormat('j').' – '.$this->end_date->translatedFormat('j F Y');
        }

        return $this->start_date->translatedFormat('j F').' – '.$this->end_date->translatedFormat('j F Y');
    }

    /**
     * Keterangan posisi terhadap hari ini untuk ditampilkan di dashboard.
     */
    public function getCountdownLabelAttribute(): string
    {
        if ($this->isBerlangsung()) {
            return 'Sedang berlangsung';
        }

        $selisih = $this->daysUntilStart();

        return match (true) {
            $selisih === 0 => 'Hari ini',
            $selisih === 1 => 'Besok',
            $selisih > 1 => "{$selisih} hari lagi",
            default => 'Sudah lewat',
        };
    }

    /**
     * Kategori yang dipakai template, ditambah Kajian untuk kebutuhan
     * reminder terpisah di dashboard.
     *
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            'Akademik' => 'Akademik',
            'Ujian' => 'Ujian',
            'Kegiatan' => 'Kegiatan',
            'Keagamaan' => 'Keagamaan',
            self::KATEGORI_KAJIAN => 'Kajian',
            'Orientasi' => 'Orientasi',
            'Rapat' => 'Rapat',
            'Libur' => 'Libur',
            'Libur/Peringatan' => 'Libur/Peringatan',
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
