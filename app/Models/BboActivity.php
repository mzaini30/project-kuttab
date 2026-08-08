<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu penugasan BBO (Belajar Bersama Orang Tua) untuk satu rombel.
 */
class BboActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'rombel_id',
        'subject_id',
        'title',
        'material',
        'instruction',
        'assigned_on',
        'due_on',
        'attachment_path',
        'tutor_id',
    ];

    protected function casts(): array
    {
        return [
            'assigned_on' => 'date',
            'due_on' => 'date',
        ];
    }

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

    public function reports(): HasMany
    {
        return $this->hasMany(BboReport::class);
    }

    /**
     * Siapkan baris laporan untuk santri rombel yang belum punya baris.
     *
     * Aman diulang: hanya menambah yang belum ada, sehingga santri yang
     * masuk rombel belakangan tetap kebagian.
     *
     * @return int jumlah baris baru
     */
    public function prepareReports(): int
    {
        $existing = $this->reports()->pluck('student_id')->all();

        $missing = $this->rombel?->students()
            ->whereNotIn('students.id', $existing)
            ->pluck('students.id')
            ->all() ?? [];

        foreach ($missing as $studentId) {
            $this->reports()->create([
                'student_id' => $studentId,
                'status' => 'belum',
            ]);
        }

        return count($missing);
    }

    /**
     * Berapa santri yang sudah menyetorkan laporan.
     */
    public function submittedCount(): int
    {
        return $this->reports()->where('status', 'sudah')->count();
    }
}
