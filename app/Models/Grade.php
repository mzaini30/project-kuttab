<?php

namespace App\Models;

use App\Support\AcademicPredikat;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_card_id',
        'subject_id',
        'score',
        'note',
    ];

    public function reportCard(): BelongsTo
    {
        return $this->belongsTo(ReportCard::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Predikat kualitatif (Istimewa/Sangat Baik/...) dari nilai kuantitatif.
     */
    public function getPredikatAttribute(): ?string
    {
        return AcademicPredikat::labelFor($this->score);
    }
}
