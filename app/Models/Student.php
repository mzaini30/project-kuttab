<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'campus_id',
        'nis',
        'name',
        'nickname',
        'gender',
        'birth_date',
        'grade_level',
        'address',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    /**
     * Kampus / rumah belajar tempat siswa terdaftar.
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Orang tua siswa (relasi ke users via pivot parent_student).
     */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'student_id', 'parent_id')
            ->withTimestamps();
    }

    /**
     * Jadwal yang diikuti siswa.
     */
    public function schedules(): BelongsToMany
    {
        return $this->belongsToMany(Schedule::class, 'schedule_student', 'student_id', 'schedule_id')
            ->withTimestamps();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function sppPayments(): HasMany
    {
        return $this->hasMany(SppPayment::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    /**
     * Label kelas SD yang mudah dibaca, mis. "Kelas 3 SD".
     */
    public function getGradeLabelAttribute(): string
    {
        return 'Kelas ' . $this->grade_level . ' SD';
    }
}
