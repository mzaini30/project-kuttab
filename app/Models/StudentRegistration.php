<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_access_code_id',
        'name',
        'nickname',
        'gender',
        'birth_place',
        'birth_date',
        'nik',
        'address',
        'previous_school',
        'registration_class',
        'campus_id',
        'father_name',
        'father_phone',
        'father_occupation',
        'mother_name',
        'mother_phone',
        'mother_occupation',
        'guardian_name',
        'guardian_phone',
        'guardian_occupation',
        'child_order',
        'height_cm',
        'blood_type',
        'birth_weight',
        'medical_history',
        'immunizations',
        'allergies',
        'father_nik',
        'father_birth_place',
        'father_birth_date',
        'father_education',
        'father_income',
        'father_address',
        'mother_nik',
        'mother_birth_place',
        'mother_birth_date',
        'mother_education',
        'mother_income',
        'mother_address',
        'guardian_nik',
        'guardian_birth_place',
        'guardian_birth_date',
        'guardian_education',
        'guardian_income',
        'guardian_address',
        'notes',
        'status',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'student_id',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'father_birth_date' => 'date',
            'mother_birth_date' => 'date',
            'guardian_birth_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'menunggu' => 'Menunggu',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
        ];
    }

    public function accessCode(): BelongsTo
    {
        return $this->belongsTo(RegistrationAccessCode::class, 'registration_access_code_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
