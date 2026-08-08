<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bill extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'student_id',
        'fee_type_id',
        'title',
        'period_month',
        'period_year',
        'amount',
        'status',
        'due_date',
        'paid_at',
        'method',
        'notes',
        'recorded_by',
        'last_reminder_at',
        'reminder_count',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'paid_at' => 'date',
            'last_reminder_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'unpaid' => 'Belum Bayar',
            'pending' => 'Menunggu Verifikasi',
            'paid' => 'Lunas',
        ];
    }

    /**
     * Label periode/judul tagihan yang mudah dibaca.
     */
    public function getLabelAttribute(): string
    {
        if ($this->period_month && $this->period_year) {
            $months = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];

            return ($months[$this->period_month] ?? $this->period_month) . ' ' . $this->period_year;
        }

        return $this->title ?? ($this->feeType?->name ?? 'Tagihan');
    }
}
