<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Capaian satu santri terhadap target bulanan halaqahnya.
 */
class MonthlyTargetStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'monthly_target_id',
        'student_id',
        'achievement',
        'status',
        'note',
        'recorded_by',
    ];

    public function monthlyTarget(): BelongsTo
    {
        return $this->belongsTo(MonthlyTarget::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Kosakata status sengaja disamakan dengan rapot tahfidz supaya
     * pembacaannya konsisten lintas modul.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return TahfidzReport::STATUSES;
    }
}
