<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportCard extends Model
{
    use HasFactory;
    use LogsActivity;

    /** Cache nilai patokan agar accessor tidak mengulang query. */
    protected ?\Illuminate\Support\Collection $referenceScoresCache = null;


    protected $fillable = [
        'student_id',
        'rombel_id',
        'rank',
        'type',
        'semester',
        'academic_year',
        'kuttab',
        'homeroom_note',
        'tahsin_kuantitatif',
        'tahsin_kualitatif',
        'tahfidz_kuantitatif',
        'tahfidz_kualitatif',
        'sick_days',
        'permit_days',
        'absent_days',
        'promotion_status',
        'next_kuttab',
        'principal_note',
        'homeroom_teacher_id',
        'principal_id',
        'created_by',
    ];

    /** @var array<int, string> Jenis rapot yang tersedia. */
    public const TYPES = [
        'mid'      => 'MID Semester',
        'semester' => 'Semester',
    ];

    /** @var array<int, string> Pilihan nilai kualitatif Tahsin & Tahfidz rapot MID. */
    public const QURAN_KUALITATIF = ['Terlampaui', 'Tercapai', 'Belum Tercapai'];

    /**
     * Susunan baris tetap rapot MID Semester: kategori → mata pelajaran.
     * Tiap mapel berupa daftar nama; nama pertama menjadi label cetak, sisanya
     * nama mapel alternatif yang dipakai bila mapel utama belum bernilai.
     * Kategori Murofaqot bergantung pada kelas, lihat MID_MUROFAQOT.
     *
     * @var array<string, array<int, array<int, string>>>
     */
    public const MID_LAYOUT = [
        'Muatan Khusus' => [
            ["Syu'abul Iman"],
            ['Adab'],
        ],
        'Tsaqofah' => [
            ['Kisah'],
            ["Hadits dan Do'a"],
            ['Fiqih'],
            ['Bahasa Arab/Kitabah'],
        ],
        'Murofaqot' => [],
    ];

    /**
     * Mapel Murofaqot rapot MID: Kuttab 0 (Tamhidi) berbeda dengan kelas 1–6.
     *
     * @var array<string, array<int, array<int, string>>>
     */
    public const MID_MUROFAQOT = [
        'tamhidi' => [
            ['Calis', 'Bahasa Indonesia'],
            ['Berhitung', 'Matematika'],
            ['Kreatifitas', 'Kreativitas'],
        ],
        'kelas' => [
            ['Bahasa Indonesia'],
            ['Matematika'],
            ['IPA/IPS', 'IPA', 'IPS'],
        ],
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Wali kelas penandatangan rapot.
     */
    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homeroom_teacher_id');
    }

    /**
     * Kepala Kuttab penandatangan rapot.
     */
    public function principal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'principal_id');
    }

    /**
     * Kepala Kuttab penandatangan rapot: FK rapot bila diisi, selain itu
     * pengguna ber-peran kepala_kuttab (menu Users, role "Kepala Kuttab").
     */
    public function resolvedPrincipal(): ?User
    {
        return $this->principal ?? User::query()->where('role', 'kepala_kuttab')->first();
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Nilai mapel patokan rapot ini: lembar Olah Nilai Mapel (score_sheets)
     * rombel/periode yang sama. Jenis mid memakai mid_score, selain itu
     * report_score. Mapel yang nilainya tidak ada di lembar turun ke
     * nilai rapot (grades). Diurutkan per subject_id.
     *
     * @return \Illuminate\Support\Collection<int, array{subject: ?Subject, score: float, source: string}>
     */
    public function referenceScores(): \Illuminate\Support\Collection
    {
        if ($this->referenceScoresCache !== null) {
            return $this->referenceScoresCache;
        }

        $bySubject = new \Illuminate\Support\Collection();

        $rombel = $this->resolvedRombel();
        if ($rombel) {
            $rows = ScoreSheetStudent::query()
                ->where('student_id', $this->student_id)
                ->whereHas('scoreSheet', fn ($q) => $q
                    ->where('rombel_id', $rombel->id)
                    ->where('semester', $this->semester)
                    ->where('academic_year', $this->academic_year))
                ->with(['scoreSheet', 'scoreSheet.subject'])
                ->get();

            foreach ($rows as $row) {
                $score = $this->type === 'mid' ? $row->mid_score : $row->report_score;
                if ($score === null) {
                    continue;
                }

                $bySubject[$row->scoreSheet->subject_id] = [
                    'subject' => $row->scoreSheet->subject,
                    'score' => $score,
                    'note' => $row->description,
                    'source' => 'lembar',
                ];
            }
        }

        foreach ($this->grades()->with('subject')->get() as $grade) {
            $bySubject[$grade->subject_id] ??= [
                'subject' => $grade->subject,
                'score' => $grade->score,
                'source' => 'rapot',
            ];
        }

        return $this->referenceScoresCache = $bySubject
            ->filter(fn (array $r): bool => $r['score'] !== null)
            ->values();
    }

    /** Rata-rata nilai patokan (lembar olah nilai, fallback nilai rapot). */
    public function getReferenceAverageAttribute(): ?float
    {
        $scores = $this->referenceScores()->pluck('score');

        return $scores->isEmpty() ? null : round((float) $scores->avg(), 1);
    }

    /** Jumlah mapel bernilai pada patokan lembar olah nilai. */
    public function getReferenceCountAttribute(): int
    {
        return $this->referenceScores()->count();
    }

    public function getSemesterLabelAttribute(): string
    {
        return $this->semester == 1 ? 'Ganjil' : 'Genap';
    }

    /**
     * Nomor urut/absen santri dalam rombel (kolom "NOMOR" pada rapot & leger).
     */
    public function getRollNumberAttribute(): ?int
    {
        if (! $this->rombel_id) {
            return null;
        }

        $student = $this->rombel?->students()
            ->where('students.id', $this->student_id)
            ->first();

        return $student?->pivot?->roll_number;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? 'Semester';
    }

    /**
     * Total hari ketidakhadiran.
     */
    public function getTotalAbsenceAttribute(): int
    {
        return (int) $this->sick_days + (int) $this->permit_days + (int) $this->absent_days;
    }

    /**
     * Rata-rata nilai seluruh mata pelajaran pada rapot ini.
     */
    public function getAverageScoreAttribute(): float
    {
        if (array_key_exists('grades_avg_score', $this->attributes)) {
            return round((float) $this->attributes['grades_avg_score'], 1);
        }

        if ($this->relationLoaded('grades')) {
            return round((float) $this->grades->avg('score'), 1);
        }

        return round((float) $this->grades()->avg('score'), 1);
    }

    /**
     * Jumlah nilai seluruh mata pelajaran (untuk baris "Jumlah Nilai").
     */
    public function getTotalScoreAttribute(): float
    {
        return round((float) $this->grades()->sum('score'), 2);
    }

    /**
     * Nilai dikelompokkan per kategori mapel sesuai urutan rapot.
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, Grade>>
     */
    public function gradesByCategory(): \Illuminate\Support\Collection
    {
        $grades = $this->grades()
            ->with('subject')
            ->get()
            ->sortBy(fn (Grade $g) => $g->subject?->sort_order ?? 0)
            ->groupBy(fn (Grade $g) => $g->subject?->category ?? 'lainnya');

        // Urutkan grup mengikuti urutan Subject::CATEGORIES.
        $order = array_keys(Subject::CATEGORIES);

        return $grades->sortBy(fn ($items, $key) => array_search($key, $order, true) === false
            ? PHP_INT_MAX
            : array_search($key, $order, true));
    }

    /**
     * Baris nilai rapot MID sesuai MID_LAYOUT. Mapel yang belum bernilai tetap
     * tampil dengan grade null agar susunan cetak selalu sama.
     * Nilai & deskripsi berpatokan pada lembar Olah Nilai Mapel
     * (lihat referenceScores); nilai rapot (grades) hanya fallback.
     *
     * @return array<string, array<int, array{label: string, grade: ?Grade}>>
     */
    public function midRows(): array
    {
        $byName = $this->loadMissing('grades.subject')->grades
            ->keyBy(fn (Grade $g) => self::normalizeSubjectName($g->subject?->name ?? ''));

        $refByName = $this->referenceScores()
            ->filter(fn (array $r): bool => $r['subject'] !== null)
            ->keyBy(fn (array $r): string => self::normalizeSubjectName($r['subject']->name));

        $layout = self::MID_LAYOUT;
        $layout['Murofaqot'] = self::MID_MUROFAQOT[$this->levelIndex() > 0 ? 'kelas' : 'tamhidi'];

        $rows = [];
        foreach ($layout as $category => $subjects) {
            foreach ($subjects as $names) {
                $grade = null;
                $ref = null;
                foreach ($names as $name) {
                    $key = self::normalizeSubjectName($name);
                    if ($grade === null) {
                        $grade = $byName->get($key);
                    }
                    if ($ref === null) {
                        $ref = $refByName->get($key);
                    }
                }

                if ($ref !== null) {
                    // Patokan lembar mengimpa nilai & deskripsi nilai rapot.
                    if ($grade === null) {
                        $grade = new Grade([
                            'subject_id' => $ref['subject']->id,
                            'score' => $ref['score'],
                        ]);
                        $grade->setRelation('subject', $ref['subject']);
                    }

                    $grade->score = $ref['score'];
                    $grade->note = $ref['note'] ?? $grade->note;
                }

                $rows[$category][] = ['label' => $names[0], 'grade' => $grade];
            }
        }

        return $rows;
    }

    /**
     * Rombel rapot; bila rapot belum tertaut, rombel santri pada tahun ajaran
     * rapot tersebut.
     */
    public function resolvedRombel(): ?Rombel
    {
        return $this->rombel ?? $this->student?->currentRombel($this->academic_year);
    }

    /**
     * Tingkat kelas: 0 = Tamhidi, 1 = Awwal, … 6 = Saadis (urutan
     * Rombel::LEVELS). Null bila rombel tidak diketahui.
     */
    public function levelIndex(): ?int
    {
        $level = $this->resolvedRombel()?->level ?? $this->kuttab ?? $this->student?->kuttab;

        foreach (Rombel::LEVELS as $index => $name) {
            if ($level && self::normalizeSubjectName($level) === self::normalizeSubjectName($name)) {
                return $index;
            }
        }

        return null;
    }

    /** Nama Kuttab untuk identitas rapot: nama rombel (level + paralel). */
    public function kuttabLabel(): ?string
    {
        return $this->resolvedRombel()?->name ?? $this->kuttab ?? $this->student?->kuttab;
    }

    /**
     * Penandatangan rapot MID: satu wali kelas, diambil dari rombel santri
     * (homeroom_teacher_id rombel; bila kosong, FK rapot).
     *
     * @return array<int, ?User>
     */
    public function midSignatories(): array
    {
        $rombel = $this->resolvedRombel();
        $waliSatu = $rombel?->homeroomTeacher ?? $this->homeroomTeacher;

        // Tamhidi memakai dua wali kelas: wali utama dan pendamping.
        if ($rombel?->level === 'Tamhidi') {
            $waliDua = $rombel->assistantTeacher;

            return array_values(array_filter([$waliSatu, $waliDua], static fn ($wali): bool => $wali !== null));
        }

        return array_values(array_filter([$waliSatu], static fn ($wali): bool => $wali !== null));
    }

    /**
     * Nilai mapel berdasarkan nama (dipakai untuk baris Qur'an rapot MID).
     */
    public function gradeForSubjectName(string $name): ?Grade
    {
        $key = self::normalizeSubjectName($name);

        return $this->loadMissing('grades.subject')->grades
            ->first(fn (Grade $g) => self::normalizeSubjectName($g->subject?->name ?? '') === $key);
    }

    /** Samakan penulisan nama mapel: huruf kecil, tanpa spasi & tanda baca. */
    protected static function normalizeSubjectName(string $name): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($name));
    }
}
