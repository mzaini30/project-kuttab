<?php

namespace App\Support;

/**
 * Konversi nilai → predikat untuk rapot QUR'AN (Tahsin & Tahfidz/Juziyah).
 * Skala Arab yang dipakai pada Form Juziyah Kuttab Baitul Izzah.
 *
 * 90 s.d 100  → Mumtaz
 * 80 s.d < 90 → Jayyid Jiddan
 * 70 s.d < 80 → Jayyid
 * 60 s.d < 70 → Maqbul
 * < 60        → Rasib
 */
class QuranPredikat
{
    /** @var array<int, array{min: int, label: string}> */
    public const INTERVALS = [
        ['min' => 90, 'label' => 'Mumtaz'],
        ['min' => 80, 'label' => 'Jayyid Jiddan'],
        ['min' => 70, 'label' => 'Jayyid'],
        ['min' => 60, 'label' => 'Maqbul'],
        ['min' => 0,  'label' => 'Rasib'],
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

        return 'Rasib';
    }

    /**
     * Tabel keterangan interval untuk footer rapot Qur'an.
     *
     * @return array<string, string>
     */
    public static function legend(): array
    {
        return [
            '90 s.d 100'  => 'Mumtaz',
            '80 s.d < 90' => 'Jayyid Jiddan',
            '70 s.d < 80' => 'Jayyid',
            '60 s.d < 70' => 'Maqbul',
            '< 60'        => 'Rasib',
        ];
    }
}
