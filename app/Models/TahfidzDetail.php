<?php

namespace App\Models;

use App\Support\QuranPredikat;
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
        'score',
        'predikat',
        'murojaah_status',
        'sort_order',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(TahfidzReport::class, 'tahfidz_report_id');
    }

    /**
     * Predikat Qur'an: pakai kolom manual bila diisi, jika tidak
     * turunkan dari nilai angka (Mumtaz/Jayyid Jiddan/Jayyid/Maqbul).
     */
    public function getPredikatLabelAttribute(): ?string
    {
        return $this->predikat ?: QuranPredikat::labelFor($this->score);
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
