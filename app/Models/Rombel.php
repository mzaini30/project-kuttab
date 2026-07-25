<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rombel extends Model
{
    use HasFactory;

    /** Level Kuttab, urut dari terendah ke tertinggi. */
    public const LEVELS = [
        'Tamhidi', 'Awwal', 'Tsaani', 'Tsaalits', 'Raabi\'', 'Khaamis', 'Saadis',
    ];

    /** Kelas paralel. */
    public const PARALELS = ['Alif', 'Ba\'', 'Ta\''];

    protected $fillable = [
        'campus_id',
        'academic_year',
        'level',
        'paralel',
        'code',
        'name',
        'homeroom_teacher_id',
        'assistant_teacher_id',
        'created_by',
    ];

    protected static function booted(): void
    {
        // Isi nama tampilan otomatis bila kosong, mis. "Awwal Alif 1A".
        static::saving(function (Rombel $rombel): void {
            if (blank($rombel->name)) {
                $rombel->name = trim(implode(' ', array_filter([
                    $rombel->level,
                    $rombel->paralel,
                    $rombel->code,
                ])));
            }
        });
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homeroom_teacher_id');
    }

    public function assistantTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assistant_teacher_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'rombel_student')
            ->withPivot('roll_number')
            ->withTimestamps()
            ->orderByPivot('roll_number');
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }
}
