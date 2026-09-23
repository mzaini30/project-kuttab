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

    protected $fillable = [
        'student_id',
        'rombel_id',
        'rank',
        'type',
        'semester',
        'academic_year',
        'kuttab',
        'homeroom_note',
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

    /**
     * Susunan baris tetap rapot MID Semester: kategori → mata pelajaran.
     * Tiap mapel berupa daftar nama; nama pertama menjadi label cetak, sisanya
     * nama mapel alternatif yang dipakai bila mapel utama belum bernilai.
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
        'Murofaqot' => [
            ['Calis', 'Bahasa Indonesia'],
            ['Berhitung', 'Matematika'],
            ['Kreatifitas', 'Kreativitas'],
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

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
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
     *
     * @return array<string, array<int, array{label: string, grade: ?Grade}>>
     */
    public function midRows(): array
    {
        $byName = $this->loadMissing('grades.subject')->grades
            ->keyBy(fn (Grade $g) => self::normalizeSubjectName($g->subject?->name ?? ''));

        $rows = [];
        foreach (self::MID_LAYOUT as $category => $subjects) {
            foreach ($subjects as $names) {
                $grade = null;
                foreach ($names as $name) {
                    if ($grade = $byName->get(self::normalizeSubjectName($name))) {
                        break;
                    }
                }

                $rows[$category][] = ['label' => $names[0], 'grade' => $grade];
            }
        }

        return $rows;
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
