<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pertemuan pembinaan pada berkas Klinik Adab.
 */
class AdabSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'adab_case_id',
        'held_on',
        'topic',
        'notes',
        'progress',
        'conducted_by',
    ];

    protected function casts(): array
    {
        return [
            'held_on' => 'date',
        ];
    }

    public function adabCase(): BelongsTo
    {
        return $this->belongsTo(AdabCase::class);
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }

    /** @return array<string, string> */
    public static function progressOptions(): array
    {
        return [
            'membaik' => 'Membaik',
            'tetap' => 'Tetap',
            'menurun' => 'Menurun',
        ];
    }
}
