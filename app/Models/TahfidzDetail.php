<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TahfidzDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'tahfidz_report_id',
        'surah',
        'juz',
        'from_ayah',
        'to_ayah',
        'predikat',
        'murojaah_status',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(TahfidzReport::class, 'tahfidz_report_id');
    }

    /** @return array<string, string> */
    public static function murojaahOptions(): array
    {
        return [
            'lancar' => 'Lancar',
            'cukup' => 'Cukup',
            'kurang' => 'Kurang',
        ];
    }
}
