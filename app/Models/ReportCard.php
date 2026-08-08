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
}
