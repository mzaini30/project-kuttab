<?php

namespace App\Models;

use App\Support\QuranPredikat;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TahsinAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'tahsin_report_id',
        'aspect',
        'target',
        'achievement',
        'score',
        'predikat',
        'note',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(TahsinReport::class, 'tahsin_report_id');
    }

    /**
     * Predikat Qur'an: pakai kolom manual bila diisi, jika tidak
     * turunkan dari nilai angka (Mumtaz/Jayyid Jiddan/Jayyid/Maqbul).
     */
    public function getPredikatLabelAttribute(): ?string
    {
        return $this->predikat ?: QuranPredikat::labelFor($this->score);
    }

    /** @return array<int, string> Aspek penilaian tahsin standar. */
    public static function aspectOptions(): array
    {
        return ['Makhraj', 'Tajwid', 'Kelancaran', 'Adab'];
    }
}
