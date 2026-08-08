<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Satu jejak perubahan data.
 */
class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'changes',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Nama jenis data yang enak dibaca, mis. "Tagihan" untuk App\Models\Bill.
     */
    public function getSubjectNameAttribute(): string
    {
        return self::subjectNames()[$this->subject_type] ?? class_basename($this->subject_type);
    }

    /** @return array<string, string> */
    public static function actionOptions(): array
    {
        return [
            'created' => 'Dibuat',
            'updated' => 'Diubah',
            'deleted' => 'Dihapus',
        ];
    }

    /**
     * Padanan nama Indonesia untuk model yang dicatat.
     *
     * @return array<class-string, string>
     */
    public static function subjectNames(): array
    {
        return [
            Student::class => 'Santri',
            Bill::class => 'Tagihan',
            ReportCard::class => 'Rapot',
            User::class => 'Pengguna',
            StudentPermit::class => 'Perizinan Santri',
            FosterContribution::class => 'Setoran Wali Asuh',
            Role::class => 'Peran',
        ];
    }
}
