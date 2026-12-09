<?php

namespace App\Models;

use App\Support\AcademicPredikat;
use App\Support\OlahNilaiPredikat;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris nilai satu santri pada lembar Olah Nilai Mapel.
 *
 * Seluruh nilai turunan (rata-rata sikap, NTH, NUH, NAK, nilai rapot) dihitung
 * di sini — persis mengikuti rumus pada sheet "Rekap" dan "RAPORT" berkas Excel:
 *
 *   Sikap tiap pertemuan = D + T + A          (tiap aspek 20/25/30, maks 90)
 *   Sikap ujian          = D + T + J
 *   Rata-rata Sikap      = AVERAGE(seluruh pertemuan + MID + Semester)
 *   NTH                  = AVERAGE(nilai tugas harian)
 *   NUH                  = AVERAGE(nilai ulangan harian)
 *   NAK                  = NTH·30% + NUH·20% + MID·20% + Semester·30%
 *   Nilai Rapot          = Rata-rata Sikap·55% + NAK·45%
 */
class ScoreSheetStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'score_sheet_id',
        'student_id',
        'attitude_meetings',
        'attitude_mid',
        'attitude_semester',
        'assignments',
        'quizzes',
        'mid_score',
        'semester_score',
        'academic_override',
        'description',
    ];

    protected $casts = [
        'attitude_meetings' => 'array',
        'attitude_mid' => 'array',
        'attitude_semester' => 'array',
        'assignments' => 'array',
        'quizzes' => 'array',
        'mid_score' => 'float',
        'semester_score' => 'float',
        'academic_override' => 'float',
    ];

    public function scoreSheet(): BelongsTo
    {
        return $this->belongsTo(ScoreSheet::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // ---------------------------------------------------------------- SIKAP

    /**
     * Total nilai sikap tiap pertemuan (D+T+A). Pertemuan kosong dilewati.
     *
     * @return array<int, float>
     */
    public function getAttitudeMeetingTotalsAttribute(): array
    {
        return array_values(array_filter(
            array_map(
                fn ($row): ?float => self::sumAspects($row, ['d', 't', 'a']),
                $this->attitude_meetings ?? []
            ),
            fn (?float $total): bool => $total !== null
        ));
    }

    /** Total nilai sikap saat ujian MID (D+T+J). */
    public function getAttitudeMidTotalAttribute(): ?float
    {
        return self::sumAspects($this->attitude_mid, ['d', 't', 'j']);
    }

    /** Total nilai sikap saat ujian Semester (D+T+J). */
    public function getAttitudeSemesterTotalAttribute(): ?float
    {
        return self::sumAspects($this->attitude_semester, ['d', 't', 'j']);
    }

    /** Rata-rata seluruh nilai sikap (harian + ujian). */
    public function getAttitudeAverageAttribute(): ?float
    {
        $values = $this->attitude_meeting_totals;

        foreach ([$this->attitude_mid_total, $this->attitude_semester_total] as $exam) {
            if ($exam !== null) {
                $values[] = $exam;
            }
        }

        return self::average($values);
    }

    // ------------------------------------------------------------- AKADEMIK

    /** Nilai Tugas Harian — rata-rata seluruh tugas yang terisi. */
    public function getAssignmentAverageAttribute(): ?float
    {
        return self::average(self::scoreList($this->assignments));
    }

    /** Nilai Ulangan Harian — rata-rata seluruh ulangan yang terisi. */
    public function getQuizAverageAttribute(): ?float
    {
        return self::average(self::scoreList($this->quizzes));
    }

    /**
     * Nilai Akhir Akademik (NAK) hasil perhitungan bobot.
     * Komponen yang belum diisi dihitung sebagai 0, seperti pada Excel.
     */
    public function getAcademicComputedAttribute(): ?float
    {
        $sheet = $this->scoreSheet;

        $components = [
            [$this->assignment_average, $sheet?->weight_assignment ?? 30],
            [$this->quiz_average, $sheet?->weight_quiz ?? 20],
            [$this->mid_score, $sheet?->weight_mid ?? 20],
            [$this->semester_score, $sheet?->weight_semester ?? 30],
        ];

        // Belum ada satu pun komponen → belum bisa dinilai.
        if (! array_filter($components, fn (array $c): bool => $c[0] !== null)) {
            return null;
        }

        $total = 0.0;
        foreach ($components as [$value, $weight]) {
            $total += (float) $value * ((float) $weight / 100);
        }

        // Dibulatkan sekadar untuk meredam noise floating-point, bukan presisi nilai.
        return round($total, 4);
    }

    /** NAK final: pakai nilai perbaikan bila diisi. */
    public function getAcademicFinalAttribute(): ?float
    {
        return $this->academic_override ?? $this->academic_computed;
    }

    public function getAcademicPredikatAttribute(): ?string
    {
        return OlahNilaiPredikat::labelFor($this->academic_final);
    }

    // ----------------------------------------------------------- NILAI RAPOT

    /** Nilai Rapot = rata-rata sikap · bobot sikap + NAK · bobot akademik. */
    public function getReportScoreAttribute(): ?float
    {
        $attitude = $this->attitude_average;
        $academic = $this->academic_final;

        if ($attitude === null && $academic === null) {
            return null;
        }

        $sheet = $this->scoreSheet;

        $score = (float) $attitude * (($sheet?->weight_attitude ?? 55) / 100)
            + (float) $academic * (($sheet?->weight_academic ?? 45) / 100);

        return round($score, 2);
    }

    public function getReportPredikatAttribute(): ?string
    {
        return AcademicPredikat::labelFor($this->report_score);
    }

    // ------------------------------------------------- PENULISAN PER KOLOM

    /**
     * Simpan nilai sikap satu pertemuan tanpa mengganggu pertemuan lain.
     *
     * @param  array<string, int|string|null>  $aspects  ['d' => 30, 't' => 25, 'a' => 20]
     */
    public function setMeetingAspects(int $index, array $aspects): void
    {
        $meetings = $this->attitude_meetings ?? [];

        // Lubang di tengah diisi array kosong agar indeks tetap konsisten.
        for ($i = 0; $i < $index; $i++) {
            $meetings[$i] ??= [];
        }

        $filled = [];
        foreach (['d', 't', 'a'] as $key) {
            $value = $aspects[$key] ?? null;
            if ($value !== null && $value !== '') {
                $filled[$key] = (int) $value;
            }
        }

        $meetings[$index] = $filled;

        $this->attitude_meetings = array_values($meetings);
    }

    /**
     * Simpan satu nilai akademik (tugas/ulangan) pada urutan tertentu.
     *
     * @param  'assignments'|'quizzes'  $column
     */
    public function setScoreAt(string $column, int $index, int|float|string|null $score): void
    {
        $rows = $this->{$column} ?? [];

        for ($i = 0; $i < $index; $i++) {
            $rows[$i] ??= [];
        }

        $rows[$index] = ($score === null || $score === '')
            ? []
            : ['score' => (float) $score];

        $this->{$column} = array_values($rows);
    }

    /**
     * Nilai sikap satu pertemuan (untuk mengisi ulang form).
     *
     * @return array<string, int|null>
     */
    public function meetingAspects(int $index): array
    {
        $row = $this->attitude_meetings[$index] ?? [];

        return [
            'd' => $row['d'] ?? null,
            't' => $row['t'] ?? null,
            'a' => $row['a'] ?? null,
        ];
    }

    /**
     * Nilai sikap berdasarkan slot mobile (0–5 harian, 6 MID, 7 Semester).
     *
     * @return array<string, int|null>
     */
    public function attitudeSlotAspects(int $index): array
    {
        if ($index === 6 || $index === 7) {
            $column = $index === 6 ? 'attitude_mid' : 'attitude_semester';
            $row = $this->{$column} ?? [];

            // Fallback aman bila sebelumnya sudah terlanjur tersimpan di slot harian ke-7/8.
            if (! array_filter($row, fn ($v): bool => $v !== null && $v !== '')) {
                $legacy = $this->attitude_meetings[$index] ?? [];
                if (array_filter($legacy, fn ($v): bool => $v !== null && $v !== '')) {
                    return [
                        'd' => $legacy['d'] ?? null,
                        't' => $legacy['t'] ?? null,
                        'j' => $legacy['a'] ?? null,
                    ];
                }
            }

            return [
                'd' => $row['d'] ?? null,
                't' => $row['t'] ?? null,
                'j' => $row['j'] ?? null,
            ];
        }

        return $this->meetingAspects($index);
    }

    /**
     * Simpan nilai sikap berdasarkan slot mobile:
     * 0–5 masuk sikap harian (D/T/A), 6 masuk sikap MID (D/T/J), 7 masuk sikap Semester (D/T/J).
     *
     * @param  array<string, int|string|null>  $aspects
     */
    public function setAttitudeSlotAspects(int $index, array $aspects): void
    {
        if ($index === 6 || $index === 7) {
            $column = $index === 6 ? 'attitude_mid' : 'attitude_semester';
            $filled = [];

            foreach (['d', 't', 'j'] as $key) {
                $value = $aspects[$key] ?? null;
                if ($value !== null && $value !== '') {
                    $filled[$key] = (int) $value;
                }
            }

            $this->{$column} = $filled === [] ? null : $filled;

            // Bersihkan data lama pada indeks 6/7 di attitude_meetings agar tidak terhitung ganda.
            $meetings = $this->attitude_meetings ?? [];
            if (isset($meetings[$index])) {
                $meetings[$index] = [];
                while ($meetings !== [] && end($meetings) === []) {
                    array_pop($meetings);
                }
                $this->attitude_meetings = array_values($meetings);
            }

            return;
        }

        $this->setMeetingAspects($index, $aspects);
    }

    /**
     * Nilai akademik pada urutan tertentu.
     *
     * @param  'assignments'|'quizzes'  $column
     */
    public function scoreAt(string $column, int $index): ?float
    {
        $score = $this->{$column}[$index]['score'] ?? null;

        return ($score === null || $score === '') ? null : (float) $score;
    }

    // ---------------------------------------------------------------- HELPER

    /**
     * Jumlahkan aspek yang diminta. Mengembalikan null bila tak satu pun terisi.
     *
     * @param  array<string, mixed>|null  $row
     * @param  array<int, string>  $keys
     */
    protected static function sumAspects(?array $row, array $keys): ?float
    {
        if (! $row) {
            return null;
        }

        $total = 0.0;
        $filled = false;

        foreach ($keys as $key) {
            $value = $row[$key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $total += (float) $value;
            $filled = true;
        }

        return $filled ? $total : null;
    }

    /**
     * Ambil daftar nilai dari struktur repeater [{score: 90}, ...].
     *
     * @param  array<int, mixed>|null  $rows
     * @return array<int, float>
     */
    protected static function scoreList(?array $rows): array
    {
        $values = [];

        foreach ($rows ?? [] as $row) {
            $score = is_array($row) ? ($row['score'] ?? null) : $row;
            if ($score === null || $score === '') {
                continue;
            }
            $values[] = (float) $score;
        }

        return $values;
    }

    /**
     * @param  array<int, float>  $values
     */
    protected static function average(array $values): ?float
    {
        if (! $values) {
            return null;
        }

        // Presisi penuh dipertahankan (seperti AVERAGE di Excel); pembulatan
        // dilakukan saat ditampilkan agar nilai akhir tidak melenceng.
        return round(array_sum($values) / count($values), 4);
    }
}
