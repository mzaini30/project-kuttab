<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_id',
        'tutor_id',
        'campus_id',
        'title',
        'type',
        'start_time',
        'end_time',
        'link',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
        ];
    }

    /**
     * Mata pelajaran dari jadwal ini.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Tutor pengampu jadwal ini.
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    /**
     * Kampus / rumah belajar tempat jadwal berlangsung.
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Siswa/santri yang terdaftar pada jadwal ini.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'schedule_student', 'schedule_id', 'student_id')
            ->withTimestamps();
    }

    /**
     * Presensi/logbook pada jadwal ini.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
