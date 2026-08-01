<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu pertemuan pada Jurnal Pembelajaran Guru Mapel.
 *
 * Mencatat apa yang diajarkan (materi), penilaian apa yang dilakukan, dan
 * siapa yang tidak hadir — tiga kolom isi pada jurnal cetak. Identitas
 * kop-nya menempel pada lembar Olah Nilai Mapel ({@see ScoreSheet}).
 */
class JournalEntry extends Model
{
    use HasFactory;

    /** Jenis penilaian yang bisa dilakukan pada satu pertemuan. */
    public const ASSESSMENT_TYPES = [
        'tugas' => 'Tugas Harian',
        'ulangan' => 'Ulangan Harian',
        'hafalan' => 'Hafalan',
        'praktik' => 'Praktik',
        'mid' => 'MID Semester',
        'semester' => 'Ujian Semester',
    ];

    protected $fillable = [
        'score_sheet_id',
        'meeting_no',
        'held_on',
        'topic',
        'assessment_types',
        'attitude_index',
        'attendance_recorded_at',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'meeting_no' => 'integer',
        'held_on' => 'date',
        'assessment_types' => 'array',
        'attitude_index' => 'integer',
        'attendance_recorded_at' => 'datetime',
    ];

    public function scoreSheet(): BelongsTo
    {
        return $this->belongsTo(ScoreSheet::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** Santri yang tidak hadir pada pertemuan ini. */
    public function absences(): HasMany
    {
        return $this->hasMany(JournalAbsence::class);
    }

    /** Sudahkah guru mengisi presensi pertemuan ini? */
    public function attendanceRecorded(): bool
    {
        return $this->attendance_recorded_at !== null;
    }

    /**
     * "Hari / Tanggal" seperti pada jurnal cetak, mis. "Senin, 04 Agustus 2026".
     */
    public function getDayDateLabelAttribute(): ?string
    {
        return $this->held_on?->translatedFormat('l, d F Y');
    }

    /**
     * Jenis penilaian dalam bentuk terbaca, mis. "Tugas Harian, Ulangan Harian".
     */
    public function getAssessmentLabelAttribute(): ?string
    {
        $labels = array_map(
            fn (string $key): string => self::ASSESSMENT_TYPES[$key] ?? $key,
            array_filter($this->assessment_types ?? [], fn ($key): bool => is_string($key))
        );

        return $labels ? implode(', ', $labels) : null;
    }

    /**
     * Isi kolom "Nama santri yang tidak hadir".
     *
     * Mengembalikan null bila presensi belum diisi — berbeda dari string kosong
     * yang berarti seluruh santri hadir. Pemanggil yang menentukan bagaimana
     * keduanya ditampilkan.
     */
    public function getAbsenceLabelAttribute(): ?string
    {
        if (! $this->attendanceRecorded()) {
            return null;
        }

        return $this->absences
            ->sortBy(fn (JournalAbsence $absence): string => $absence->student?->name ?? '')
            ->map(fn (JournalAbsence $absence): string => trim(
                ($absence->student?->name ?? 'Santri').' ('.$absence->status_initial.')'
            ))
            ->implode(', ');
    }

    /**
     * Tanggal jurnal yang sudah diisi, dipetakan ke nomor pertemuan.
     *
     * Dipakai untuk mengisi otomatis kolom tanggal pada lembar nilai supaya
     * guru tidak mengetik tanggal yang sama dua kali.
     *
     * @return array<int, string> [meeting_no => Y-m-d]
     */
    public static function datesFor(ScoreSheet $sheet): array
    {
        return $sheet->journalEntries()
            ->whereNotNull('held_on')
            ->pluck('held_on', 'meeting_no')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->all();
    }
}
