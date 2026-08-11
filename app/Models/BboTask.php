<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu kolom "Catatan Ustadz Ustadzah" pada lembar BBO.
 */
class BboTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'bbo_activity_id',
        'subject_id',
        'heading',
        'tasks',
        'sort_order',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(BboActivity::class, 'bbo_activity_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Daftar tugas dipecah per baris, baris kosong dibuang.
     *
     * @return array<int, string>
     */
    public function lines(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->tasks) ?: []),
            fn (string $line): bool => $line !== ''
        ));
    }

    /**
     * Butir siap cetak beserta jenisnya.
     *
     * Lembar aslinya tidak selalu berupa daftar bernomor: kolom Adab memuat
     * judul, kalimat instruksi, dan sederet kotak centang. Penandanya ditulis
     * di awal baris —
     *
     *   `[] ...`  kotak centang
     *   `- ...`   kalimat biasa tanpa nomor (judul/instruksi)
     *   lainnya   butir bernomor
     *
     * Penomoran hanya berjalan pada butir bernomor, sehingga judul dan kotak
     * centang tidak ikut terhitung sebagai tugas.
     *
     * @return array<int, array{tipe: string, teks: string, nomor: int|null}>
     */
    public function items(): array
    {
        $items = [];
        $nomor = 0;

        foreach ($this->lines() as $line) {
            if (preg_match('/^\[\s*\]\s*(.*)$/u', $line, $m) === 1) {
                $items[] = ['tipe' => 'centang', 'teks' => trim($m[1]), 'nomor' => null];

                continue;
            }

            if (preg_match('/^-\s+(.*)$/u', $line, $m) === 1) {
                $items[] = ['tipe' => 'teks', 'teks' => trim($m[1]), 'nomor' => null];

                continue;
            }

            $items[] = ['tipe' => 'nomor', 'teks' => $line, 'nomor' => ++$nomor];
        }

        return $items;
    }

    /**
     * Berapa butir yang benar-benar bernomor — dipakai sebagai hitungan tugas.
     */
    public function taskCount(): int
    {
        return count(array_filter($this->items(), fn (array $item): bool => $item['tipe'] === 'nomor'));
    }
}
