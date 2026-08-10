<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Capaian satu santri pada bulan berjalan.
 *
 * Targetnya melekat di sini, bukan di kelasnya: pada berkas "Laporan Capaian
 * Kelas Qur'an" seorang santri bertarget "Ummi 6" sementara temannya di
 * halaqah yang sama bertarget "Ghorib".
 */
class MonthlyTargetStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'monthly_target_id',
        'student_id',
        'tahsin_target',
        'tahsin_achievement',
        'tahsin_status',
        'tahfidz_target',
        'tahfidz_achievement',
        'tahfidz_status',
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
     * Kelas akademik santri — kolom "KUTTAB" pada berkas rekap. Tidak disimpan
     * karena sudah ada pada rombelnya.
     */
    public function kuttabLabel(): string
    {
        $rombel = $this->student?->currentRombel();

        if (! $rombel) {
            return '—';
        }

        return trim($rombel->level.' '.$rombel->paralel) ?: $rombel->name;
    }

    /**
     * Sudah ada isinya pada salah satu jalur? Baris yang benar-benar kosong
     * tidak perlu ikut dicetak sebagai capaian.
     */
    public function terisi(): bool
    {
        return filled($this->tahsin_target) || filled($this->tahsin_achievement)
            || filled($this->tahfidz_target) || filled($this->tahfidz_achievement);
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

    /**
     * Keterangan seperti tertulis pada berkas rekap ("Belum Tercapai",
     * "Terlampaui").
     */
    public static function statusLabel(?string $status): string
    {
        return self::statusOptions()[$status] ?? '—';
    }
}
