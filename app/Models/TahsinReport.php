<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahsinReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'semester',
        'academic_year',
        'level',
        'note',
        'created_by',
        'quran_coordinator_id',
        'quran_teacher_id',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Koordinator Qur'an penandatangan.
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quran_coordinator_id');
    }

    /**
     * Guru Al-Qur'an penandatangan.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quran_teacher_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(TahsinAssessment::class);
    }

    public function getSemesterLabelAttribute(): string
    {
        return $this->semester == 1 ? 'Ganjil' : 'Genap';
    }
}
