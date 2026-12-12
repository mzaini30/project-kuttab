<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Daftar surah & halaman baku untuk Form Juziyah Kuttab Baitul Izzah:
 * - Juz 30: Al-Fatihah + 37 surah Juz 'Amma (38 butir)
 * - Juz 29: Al-Mulk s.d. Al-Mursalat (11 surah)
 * - Juz 1–28: 20 halaman per juz sesuai urutan halaman mushaf (Juz 1: Halaman 2–21, Juz 2: Halaman 22–41, ..., Juz 28: Halaman 542–561)
 */
class QuranJuziyah
{
    /** @var list<string> Seluruh 114 surah Al-Qur'an untuk saran (autocomplete) input setoran. */
    public const ALL_SURAHS = [
        'QS. Al-Fatihah',
        'QS. Al-Baqarah',
        "QS. Ali 'Imran",
        "QS. An-Nisa'",
        "QS. Al-Ma'idah",
        "QS. Al-An'am",
        "QS. Al-A'raf",
        'QS. Al-Anfal',
        'QS. At-Taubah',
        'QS. Yunus',
        'QS. Hud',
        'QS. Yusuf',
        "QS. Ar-Ra'd",
        'QS. Ibrahim',
        'QS. Al-Hijr',
        'QS. An-Nahl',
        "QS. Al-Isra'",
        'QS. Al-Kahf',
        'QS. Maryam',
        'QS. Taha',
        "QS. Al-Anbiya'",
        'QS. Al-Hajj',
        "QS. Al-Mu'minun",
        'QS. An-Nur',
        'QS. Al-Furqan',
        "QS. Asy-Syu'ara'",
        'QS. An-Naml',
        'QS. Al-Qasas',
        "QS. Al-'Ankabut",
        'QS. Ar-Rum',
        'QS. Luqman',
        'QS. As-Sajdah',
        'QS. Al-Ahzab',
        "QS. Saba'",
        'QS. Fatir',
        'QS. Yasin',
        'QS. As-Saffat',
        'QS. Sad',
        'QS. Az-Zumar',
        'QS. Ghafir',
        'QS. Fussilat',
        'QS. Asy-Syura',
        'QS. Az-Zukhruf',
        'QS. Ad-Dukhan',
        'QS. Al-Jasiyah',
        'QS. Al-Ahqaf',
        'QS. Muhammad',
        'QS. Al-Fath',
        'QS. Al-Hujurat',
        'QS. Qaf',
        'QS. Az-Zariyat',
        'QS. At-Tur',
        'QS. An-Najm',
        'QS. Al-Qamar',
        'QS. Ar-Rahman',
        "QS. Al-Waqi'ah",
        'QS. Al-Hadid',
        'QS. Al-Mujadalah',
        'QS. Al-Hasyr',
        'QS. Al-Mumtahanah',
        'QS. As-Saff',
        "QS. Al-Jumu'ah",
        'QS. Al-Munafiqun',
        'QS. At-Taghabun',
        'QS. At-Talaq',
        'QS. At-Tahrim',
        'QS. Al-Mulk',
        'QS. Al-Qalam',
        'QS. Al-Haqqah',
        "QS. Al-Ma'arij",
        'QS. Nuh',
        'QS. Al-Jinn',
        'QS. Al-Muzzammil',
        'QS. Al-Muddassir',
        'QS. Al-Qiyamah',
        'QS. Al-Insan',
        'QS. Al-Mursalat',
        "QS. An-Naba'",
        "QS. An-Nazi'at",
        "QS. 'Abasa",
        'QS. At-Takwir',
        'QS. Al-Infitar',
        'QS. Al-Mutaffifin',
        'QS. Al-Insyiqaq',
        'QS. Al-Buruj',
        'QS. At-Tariq',
        "QS. Al-A'la",
        'QS. Al-Ghasyiyah',
        'QS. Al-Fajr',
        'QS. Al-Balad',
        'QS. Asy-Syams',
        'QS. Al-Lail',
        'QS. Ad-Duha',
        'QS. Al-Insyirah',
        'QS. At-Tin',
        "QS. Al-'Alaq",
        'QS. Al-Qadr',
        'QS. Al-Bayyinah',
        'QS. Az-Zalzalah',
        "QS. Al-'Adiyat",
        "QS. Al-Qari'ah",
        'QS. At-Takasur',
        "QS. Al-'Asr",
        'QS. Al-Humazah',
        'QS. Al-Fil',
        'QS. Quraisy',
        "QS. Al-Ma'un",
        'QS. Al-Kausar',
        'QS. Al-Kafirun',
        'QS. An-Nasr',
        'QS. Al-Lahab',
        'QS. Al-Ikhlas',
        'QS. Al-Falaq',
        'QS. An-Nas',
    ];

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

    /**
     * Rentang nomor halaman mushaf (20 halaman per juz) untuk Juz 1–28.
     *
     * @return array{0: int, 1: int}
     */
    public static function juzPageRange(int $juz = 1): array
    {
        $juz = max(1, min(28, $juz));
        $startPage = (($juz - 1) * 20) + 2;

        return [$startPage, $startPage + 19];
    }

    /** @return list<string> */
    public static function juzPages(int $juz = 1): array
    {
        [$startPage, $endPage] = self::juzPageRange($juz);

        return array_map(fn (int $p): string => "Halaman {$p}", range($startPage, $endPage));
    }

    /** @return list<string> */
    public static function itemsForMode(string $mode, int $juz = 1): array
    {
        return match ($mode) {
            'juz30' => self::JUZ_30_SURAHS,
            'juz29' => self::JUZ_29_SURAHS,
            'juz_halaman' => self::juzPages($juz),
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

    /**
     * Daftar item baku per juz: 38 surah (Juz 30), 11 surah (Juz 29),
     * atau 20 halaman (Juz 1-28). Dipakai menentukan juz sudah juziyah (lengkap) atau belum.
     *
     * @return list<string>
     */
    public static function expectedItems(int $juz): array
    {
        return match (true) {
            $juz === 30 => self::JUZ_30_SURAHS,
            $juz === 29 => self::JUZ_29_SURAHS,
            default => self::juzPages(max(1, min(28, $juz))),
        };
    }

    /**
     * Juz dianggap juziyah (lengkap) bila SEMUA item bakunya sudah tercatat nilai juziyahnya.
     * Nama item dinormalisasi (huruf kecil, tanpa spasi/strip/awalan "Qs.") agar data
     * lama dengan penulisan bebas tetap cocok (mis. "Al Mulk" vs "Al-Mulk").
     *
     * @param Collection $details detail juziyah santri untuk juz yang bersangkutan
     */
    public static function isJuzLengkap(Collection $details, int $juz): bool
    {
        $expected = self::expectedItems($juz);
        $kunciTerisi = collect($details->pluck('surah'))->map(fn ($nama): string => self::keyNama((string) $nama))->all();
        $kunciExpected = array_map(fn (string $item): string => self::keyNama($item), $expected);

        return count(array_intersect($kunciExpected, $kunciTerisi)) === count($kunciExpected);
    }

    /**
     * Label progres juz belum lengkap:
     * - Juz 1-28: "Hal. 22 s.d. 24 (3 dari 20 halaman)"
     * - Juz 29/30:   \"Al-Fatihah s.d. An-Naba (12 dari 38 surah)\"
     *
     * @param Collection $details detail juziyah santri untuk juz yang bersangkutan
     */
    public static function juzProgressLabel(int $juz, Collection $details): string
    {
        $expected = self::expectedItems($juz);
        $kunciTerisi = collect($details->pluck('surah'))->map(fn ($nama): string => self::keyNama((string) $nama))->all();
        // Ikuti urutan item baku; hapus duplikat nama (mis. "Al Mulk" + "Al-Mulk").
        $urutan = [];
        $terlihat = [];
        foreach ($expected as $item) {
            $kunci = self::keyNama($item);
            if (in_array($kunci, $kunciTerisi, true) && ! isset($terlihat[$kunci])) {
                $terlihat[$kunci] = true;
                $urutan[] = $item;
            }
        }

        if ($urutan === []) {
            return 'Belum ada yang terisi';
        }

        $pertama = $urutan[0];
        $terakhir = $urutan[count($urutan) - 1];

        if ($juz >= 1 && $juz <= 28) {
            $nomor = array_map(fn (string $item): int => (int) explode(' ', $item, 2)[1], $urutan);
            $rentang = $nomor[0] === $nomor[count($nomor) - 1]
                ? (string) $nomor[0]
                : $nomor[0].' s.d. '.end($nomor);

            return "Hal. {$rentang} (".count($urutan).' dari '.count($expected).' halaman)';
        }

        $rentang = $pertama === $terakhir ? $pertama : "{$pertama} s.d. {$terakhir}";

        return "{$rentang} (".count($urutan).' dari '.count($expected).' surah)';
    }

    /** Kunci nama normal untuk pencocokan item baku vs data bebas (legacy). */
    private static function keyNama(string $nama): string
    {
        $nama = strtolower(trim($nama));
        $nama = str_replace(['qs.', 'q.s.', '-', "'", '"', '’'], '', $nama);

        return str_replace(' ', '', $nama);
    }
}
