<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu santri yang tidak hadir pada satu pertemuan jurnal.
 *
 * Hanya ketidakhadiran yang disimpan; tidak adanya baris berarti hadir.
 */
class JournalAbsence extends Model
{
    use HasFactory;

    /** Status ketidakhadiran, mengikuti kolom KET (S/I/A) pada daftar hadir. */
    public const STATUSES = [
        'sakit' => 'Sakit',
        'izin' => 'Izin',
        'alpha' => 'Tanpa Keterangan',
    ];

    /** Huruf pada daftar hadir cetak. */
    public const INITIALS = [
        'sakit' => 'S',
        'izin' => 'I',
        'alpha' => 'A',
    ];

    protected $fillable = [
        'journal_entry_id',
        'student_id',
        'status',
        'notes',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusInitialAttribute(): string
    {
        return self::INITIALS[$this->status] ?? '?';
    }
}
