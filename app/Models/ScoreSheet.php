<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lembar Olah Nilai Mapel (padanan berkas Excel "Olah Nilai Mapel <MAPEL>").
 */
class ScoreSheet extends Model
{
    use HasFactory;

    /** Nilai yang boleh dipakai pada tiap aspek sikap. */
    public const ASPECT_SCORES = [20, 25, 30];

    /** Jumlah maksimal pertemuan sikap (mengikuti kolom pada Excel). */
    public const MAX_ATTITUDE_MEETINGS = 8;

    /** Jumlah maksimal Nilai Tugas Harian. */
    public const MAX_ASSIGNMENTS = 10;

    /** Jumlah maksimal Nilai Ulangan Harian. */
    public const MAX_QUIZZES = 5;

    /**
     * Jumlah pertemuan pada jurnal pembelajaran.
     *
     * Jurnal cetak sudah bernomor 1–14, jadi angka ini yang dipakai untuk
     * menyiapkan baris kosong dan memberi nomor pada aplikasi mobile. Bukan
     * batas keras: pertemuan susulan boleh melewatinya.
     */
    public const JOURNAL_MEETINGS = 14;

    protected $fillable = [
        'rombel_id',
        'subject_id',
        'tutor_id',
        'semester',
        'academic_year',
        'meeting_dates',
        'assignment_dates',
        'quiz_dates',
        'weight_assignment',
        'weight_quiz',
        'weight_mid',
        'weight_semester',
        'weight_attitude',
        'weight_academic',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'semester' => 'integer',
        'meeting_dates' => 'array',
        'assignment_dates' => 'array',
        'quiz_dates' => 'array',
        'weight_assignment' => 'integer',
        'weight_quiz' => 'integer',
        'weight_mid' => 'integer',
        'weight_semester' => 'integer',
        'weight_attitude' => 'integer',
        'weight_academic' => 'integer',
    ];

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ScoreSheetStudent::class);
    }

    /** Jurnal pembelajaran, urut menurut nomor pertemuan. */
    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class)->orderBy('meeting_no');
    }

    public function getSemesterLabelAttribute(): string
    {
        return $this->semester == 1 ? 'Ganjil' : 'Genap';
    }

    /**
     * Tahun ajaran berjalan, mis. "2026/2027".
     *
     * Tahun ajaran dianggap dimulai bulan Juli, jadi nilainya ikut bergulir
     * sendiri tiap tahun tanpa perlu diubah di kode.
     */
    public static function currentAcademicYear(): string
    {
        $now = now();
        $start = $now->month >= 7 ? $now->year : $now->year - 1;

        return $start.'/'.($start + 1);
    }

    /**
     * Tanggal penilaian ke-$index (0-based) dalam format tanggal Indonesia.
     */
    public function dateLabel(string $column, int $index): ?string
    {
        $value = ($this->{$column}[$index]['date'] ?? null);

        if (blank($value)) {
            return null;
        }

        return \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y');
    }

    public function getTitleAttribute(): string
    {
        return trim(implode(' — ', array_filter([
            $this->subject?->name,
            $this->rombel?->name,
            'Semester '.$this->semester_label.' '.$this->academic_year,
        ])));
    }

    /**
     * Tarik santri dari rombel menjadi baris nilai (yang sudah ada dilewati).
     *
     * @return int jumlah baris baru
     */
    public function syncStudentsFromRombel(): int
    {
        if (! $this->rombel) {
            return 0;
        }

        $existing = $this->rows()->pluck('student_id')->all();
        $added = 0;

        foreach ($this->rombel->students as $student) {
            if (in_array($student->id, $existing, true)) {
                continue;
            }

            $this->rows()->create(['student_id' => $student->id]);
            $added++;
        }

        return $added;
    }
}
