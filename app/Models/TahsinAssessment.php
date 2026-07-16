<?php

namespace App\Models;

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

    /** @return array<int, string> Aspek penilaian tahsin standar. */
    public static function aspectOptions(): array
    {
        return ['Makhraj', 'Tajwid', 'Kelancaran', 'Adab'];
    }
}
