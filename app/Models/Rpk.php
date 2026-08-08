<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rencana Pembelajaran Kuttab (RPK): rencana ajar guru untuk satu pokok
 * bahasan pada satu mata pelajaran & rombel, mengikuti format cetak Kuttab
 * (kolom Iman / Al-Qur'an-Hadits / Ilmu, dan tahapan Kegiatan Awal-Inti-Penutup).
 */
class Rpk extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_id',
        'rombel_id',
        'tutor_id',
        'semester',
        'topic',
        'subtopic',
        'duration_minutes',
        'iman',
        'quran_hadits',
        'ilmu',
        'activity_opening',
        'activity_core',
        'activity_closing',
        'file_path',
        'created_by',
    ];

    protected $casts = [
        'semester' => 'integer',
        'duration_minutes' => 'integer',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getSemesterLabelAttribute(): string
    {
        return $this->semester == 1 ? 'Ganjil' : 'Genap';
    }
}
