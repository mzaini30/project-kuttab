<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Surat izin santri (sakit / keperluan) beserta alur persetujuannya.
 */
class StudentPermit extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'student_id',
        'type',
        'start_date',
        'end_date',
        'reason',
        'attachment_path',
        'status',
        'decision_note',
        'submitted_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status', 'disetujui');
    }

    /**
     * Izin yang rentang tanggalnya bersinggungan dengan periode tertentu.
     */
    public function scopeOverlapping(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query
            ->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString());
    }

    public function isApproved(): bool
    {
        return $this->status === 'disetujui';
    }

    /**
     * Tanggal hari kerja yang dicakup izin ini, dipotong pada rentang periode.
     *
     * Akhir pekan dibuang memakai patokan yang sama dengan Jurnal Kehadiran
     * Asatidzah (Senin–Jumat), supaya izin yang menyeberangi akhir pekan tidak
     * menambah hitungan hari tidak masuk di rapot.
     *
     * @return array<int, string> tanggal format Y-m-d, urut
     */
    public function coveredWorkdays(?Carbon $from = null, ?Carbon $to = null): array
    {
        $start = $this->start_date->copy()->startOfDay();
        $end = $this->end_date->copy()->startOfDay();

        if ($from && $start->lt($from)) {
            $start = $from->copy()->startOfDay();
        }

        if ($to && $end->gt($to)) {
            $end = $to->copy()->startOfDay();
        }

        $dates = [];

        for ($cursor = $start; $cursor->lte($end); $cursor->addDay()) {
            if ($cursor->isWeekday()) {
                $dates[] = $cursor->toDateString();
            }
        }

        return $dates;
    }

    public function getDurationLabelAttribute(): string
    {
        $days = count($this->coveredWorkdays());

        return $days === 1 ? '1 hari kerja' : "{$days} hari kerja";
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        return [
            'sakit' => 'Sakit',
            'izin' => 'Izin Keperluan',
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'diajukan' => 'Diajukan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
        ];
    }
}
