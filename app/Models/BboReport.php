<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan orang tua atas satu kegiatan BBO.
 */
class BboReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'bbo_activity_id',
        'student_id',
        'tahsin_target',
        'tahfidz_target',
        'status',
        'done_on',
        'parent_note',
        'note_sholat',
        'note_tahsin',
        'note_adab',
        'note_learning',
        'suggestion',
        'proof_path',
        'tutor_note',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'done_on' => 'date',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(BboActivity::class, 'bbo_activity_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Kalimat poin A.2 pada cetakan, yang menyebut nama ananda beserta target
     * tahsin dan hafalannya sendiri — inilah yang membuat lembar BBO harus
     * dicetak per santri, bukan satu lembar untuk sekelas.
     */
    public function pembiasaanTahsin(): string
    {
        $nama = $this->student?->name ?? 'ananda';

        $target = array_filter([
            filled($this->tahsin_target) ? 'tahsin '.$this->tahsin_target : null,
            filled($this->tahfidz_target) ? "muroja'ah hafalannya ".$this->tahfidz_target : null,
        ]);

        $target = $target === []
            ? "tahsin dan muroja'ah hafalannya"
            : implode(' dan ', $target);

        return "Orangtua membersamai ananda {$nama} untuk {$target}.";
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'belum' => 'Belum Dikerjakan',
            'sudah' => 'Sudah Dikerjakan',
            'tidak_bisa' => 'Berhalangan',
        ];
    }
}
