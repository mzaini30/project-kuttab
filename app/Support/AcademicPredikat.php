<?php

namespace App\Support;

/**
 * Konversi nilai kuantitatif → kualitatif untuk rapot AKADEMIK,
 * sesuai tabel "Keterangan Interval Nilai" pada rapot Kuttab Baitul Izzah.
 *
 * 93 s.d 100  → Istimewa
 * 88 s.d < 93 → Sangat Baik
 * 76 s.d < 88 → Baik
 * 70 s.d < 76 → Cukup
 * < 70        → Kurang
 */
class AcademicPredikat
{
    /** @var array<int, array{min: int, label: string}> */
    public const INTERVALS = [
        ['min' => 93, 'label' => 'Istimewa'],
        ['min' => 88, 'label' => 'Sangat Baik'],
        ['min' => 76, 'label' => 'Baik'],
        ['min' => 70, 'label' => 'Cukup'],
        ['min' => 0,  'label' => 'Kurang'],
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

        return 'Kurang';
    }

    /**
     * Tabel keterangan interval untuk footer rapot.
     *
     * @return array<string, string>
     */
    public static function legend(): array
    {
        return [
            '93 s.d 100'  => 'Istimewa',
            '88 s.d < 93' => 'Sangat Baik',
            '76 s.d < 88' => 'Baik',
            '70 s.d < 76' => 'Cukup',
            '< 70'        => 'Kurang',
        ];
    }
}
