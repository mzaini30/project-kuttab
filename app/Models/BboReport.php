<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan orang tua atas satu kegiatan BBO.
 */
class BboReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'bbo_activity_id',
        'student_id',
        'status',
        'done_on',
        'parent_note',
        'proof_path',
        'tutor_note',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'done_on' => 'date',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(BboActivity::class, 'bbo_activity_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'belum' => 'Belum Dikerjakan',
            'sudah' => 'Sudah Dikerjakan',
            'tidak_bisa' => 'Berhalangan',
        ];
    }
}
