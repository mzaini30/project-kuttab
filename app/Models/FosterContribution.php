<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Setoran wali asuh yang sudah diterima — baris dasar Laporan Pembiayaan GOTAPS.
 */
class FosterContribution extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'foster_sponsorship_id',
        'period',
        'amount',
        'paid_at',
        'method',
        'reference',
        'proof_path',
        'note',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'date',
        ];
    }

    public function sponsorship(): BelongsTo
    {
        return $this->belongsTo(FosterSponsorship::class, 'foster_sponsorship_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return array<string, string> */
    public static function methodOptions(): array
    {
        return [
            'transfer' => 'Transfer Bank',
            'tunai' => 'Tunai',
            'lainnya' => 'Lainnya',
        ];
    }
}
