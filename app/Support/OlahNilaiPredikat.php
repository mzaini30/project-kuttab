<?php

namespace App\Support;

/**
 * Predikat untuk lembar Olah Nilai Mapel.
 *
 * Skala NILAI AKHIR AKADEMIK (sheet "Rekap") sedikit berbeda dari skala rapot:
 * batas bawahnya "Cukup" di 65 dan di bawahnya berstatus "Remidi".
 *
 * 93 s.d 100  → Istimewa
 * 88 s.d < 93 → Sangat Baik
 * 76 s.d < 88 → Baik
 * 65 s.d < 76 → Cukup
 * < 65        → Remidi
 *
 * Untuk NILAI RAPORT dipakai skala rapot resmi, lihat {@see AcademicPredikat}.
 */
class OlahNilaiPredikat
{
    /** @var array<int, array{min: int, label: string}> */
    public const INTERVALS = [
        ['min' => 93, 'label' => 'Istimewa'],
        ['min' => 88, 'label' => 'Sangat Baik'],
        ['min' => 76, 'label' => 'Baik'],
        ['min' => 65, 'label' => 'Cukup'],
        ['min' => 0,  'label' => 'Remidi'],
    ];

    public static function labelFor(int|float|null $score): ?string
    {
        if ($score === null) {
            return null;
        }

        foreach (self::INTERVALS as $row) {
            if ($score >= $row['min']) {
                return $row['label'];
            }
        }

        return 'Remidi';
    }

    /**
     * Tabel keterangan interval untuk footer cetakan rekap.
     *
     * @return array<string, string>
     */
    public static function legend(): array
    {
        return [
            '93 s.d 100'  => 'Istimewa',
            '88 s.d < 93' => 'Sangat Baik',
            '76 s.d < 88' => 'Baik',
            '65 s.d < 76' => 'Cukup',
            '< 65'        => 'Remidi',
        ];
    }
}
