<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu catatan kejadian pada Buku Kasus.
 */
class CaseBook extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'occurred_on',
        'category',
        'title',
        'chronology',
        'handling',
        'follow_up',
        'status',
        'reported_by',
        'adab_case_id',
    ];

    protected function casts(): array
    {
        return [
            'occurred_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Berkas Klinik Adab bila kasus ini naik jadi pembinaan.
     */
    public function adabCase(): BelongsTo
    {
        return $this->belongsTo(AdabCase::class);
    }

    public function scopeBelumSelesai(Builder $query): Builder
    {
        return $query->whereIn('status', ['baru', 'ditangani']);
    }

    public function isEscalated(): bool
    {
        return $this->adab_case_id !== null;
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return [
            'adab' => 'Adab',
            'kedisiplinan' => 'Kedisiplinan',
            'akademik' => 'Akademik',
            'kesehatan' => 'Kesehatan',
            'lainnya' => 'Lainnya',
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'baru' => 'Baru',
            'ditangani' => 'Sedang Ditangani',
            'selesai' => 'Selesai',
        ];
    }
}
