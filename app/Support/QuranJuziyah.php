<?php

namespace App\Support;

/**
 * Daftar surah & halaman baku untuk Form Juziyah Kuttab Baitul Izzah:
 * - Juz 30: Al-Fatihah + 37 surah Juz 'Amma (38 butir)
 * - Juz 29: Al-Mulk s.d. Al-Mursalat (11 surah)
 * - Juz 1–28: Halaman 2 s.d. Halaman 21 (20 halaman per juz)
 */
class QuranJuziyah
{
    /** @var list<string> */
    public const JUZ_30_SURAHS = [
        'Al-Fatihah',
        'An-Naas',
        'Al-Falaq',
        'Al-Ikhlas',
        'Al-Lahab',
        'An-Nashr',
        'Al-Kafirun',
        'Al-Kautsar',
        "Al-Ma'un",
        'Al-Quraisy',
        'Al-Fiil',
        'Al-Humazah',
        'Al-Ashr',
        'At-Takatsur',
        "Al-Qari'ah",
        "Al-'Adiyat",
        'Al-Zalzalah',
        'Al-Bayyinah',
        'Al-Qadr',
        'Al-Alaq',
        'At-Tiin',
        'Al-Insyirah',
        'Ad-Dhuha',
        'Al-Lail',
        'Asy-Syams',
        'Al-Balad',
        'Al-Fajr',
        'Al-Ghasyiyah',
        "Al-A'la",
        'At-Thariq',
        'Al-Buruj',
        'Al-Insyiqaq',
        'Al-Muthaffifin',
        'Al-Infithar',
        'At-Takwir',
        'Abasa',
        "An-Nazi'at",
        'An-Naba',
    ];

    /** @var list<string> */
    public const JUZ_29_SURAHS = [
        'Al Mulk',
        'Al Qalam',
        'Al Haqqah',
        "Al Ma'arij",
        'Nuh',
        'Al Jinn',
        'Al Muzammil',
        'Al Muddatsir',
        'Al Qiyamah',
        'Al Insan',
        'Al Mursalat',
    ];

    /** @var array<string, string> */
    public const MODES = [
        'leger' => "Leger Rapot Qur'an",
        'juz30' => 'Juziyah Juz 30',
        'juz29' => 'Juziyah Juz 29',
        'juz_halaman' => 'Juziyah Juz 1, 2, dst.',
    ];

    /** @return list<string> */
    public static function juzPages(): array
    {
        return array_map(fn (int $p): string => "Halaman {$p}", range(2, 21));
    }

    /** @return list<string> */
    public static function itemsForMode(string $mode): array
    {
        return match ($mode) {
            'juz30' => self::JUZ_30_SURAHS,
            'juz29' => self::JUZ_29_SURAHS,
            'juz_halaman' => self::juzPages(),
            default => [],
        };
    }

    public static function juzNumber(string $mode, int $requestedJuz = 1): int
    {
        return match ($mode) {
            'juz30' => 30,
            'juz29' => 29,
            default => max(1, min(28, $requestedJuz)),
        };
    }
}
