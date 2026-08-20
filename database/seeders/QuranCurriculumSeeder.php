<?php

namespace Database\Seeders;

use App\Models\QuranCurriculum;
use Illuminate\Database\Seeder;

/**
 * Silabus baku dari berkas "Kurikulum_Tahsin_Tahfidz_Kuttab_OK.xlsx" —
 * 7 jenjang (Tamhidi–Saadis) × 12 bulan tahun ajaran (Juli–Juni).
 */
class QuranCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $months = array_keys(QuranCurriculum::monthOptions());

        $grades = [
            'Tamhidi' => [
                ['Ummi 1 hal 1–5', 'Al-Fatihah'],
                ['Ummi 1 hal 6–15', 'An-Nas'],
                ['Ummi 1 hal 16–25', 'Al-Falaq'],
                ['Ummi 1 hal 26–35', 'Al-Ikhlas dan Al-Lahab'],
                ['Ummi 1 hal 36–40', 'An-Nashr'],
                ['Ummi 1 hal 36–40', 'An-Nashr'],
                ['Ummi 2 hal 1–10', 'Al-Kafirun'],
                ['Ummi 2 hal 11–14', 'Al-Kafirun'],
                ['Ummi 2 hal 15–20', 'Al-Kautsar'],
                ['Ummi 2 hal 21–34', "Al-Ma'un"],
                ['Ummi 2 hal 35–40', 'Quraisy'],
                ['Ummi 2 hal 35–40', 'Quraisy'],
            ],
            'Awwal' => [
                ['Ummi 1 hal 1–10', 'Al-Fatihah, An-Nas'],
                ['Ummi 1 hal 11–25', 'Al-Falaq, Al-Ikhlas'],
                ['Ummi 1 hal 26–40; Ummi 2 hal 1–5', 'Al-Lahab dan An-Nashr'],
                ['Ummi 2 hal 6–15', "Al-Kafirun, Al-Kautsar, Al-Ma'un ayat 1–4"],
                ['Ummi 2 hal 16–20', "Al-Ma'un ayat 5–7 dan Quraisy"],
                ['Ummi 2 hal 16–20', "Al-Ma'un ayat 5–7 dan Quraisy"],
                ['Ummi 2 hal 21–35', 'Al-Fil dan Al-Humazah'],
                ['Ummi 2 hal 36–40', "Al-'Ashr dan At-Takatsur"],
                ['Ummi 3 hal 1–10', "Al-Qari'ah"],
                ['Ummi 3 hal 11–30', "Al-'Adiyat dan Az-Zalzalah ayat 1–4"],
                ['Ummi 3 hal 31–40', 'Az-Zalzalah ayat 5–8'],
                ['Ummi 3 hal 31–40', 'Az-Zalzalah ayat 5–8'],
            ],
            'Tsaani' => [
                ['Ummi 4 hal 1–10', 'Al-Bayyinah'],
                ['Ummi 4 hal 11–25', "Al-Qadr dan Al-'Alaq ayat 1–15"],
                ['Ummi 4 hal 26–40; Ummi 5 hal 1–5', "Al-'Alaq ayat 16–19 dan At-Tin"],
                ['Ummi 4 hal 6–15', 'Al-Insyirah dan Adh-Dhuha ayat 1–4'],
                ['Ummi 5 hal 16–20', 'Adh-Dhuha ayat 5–11'],
                ['Ummi 5 hal 16–20', 'Adh-Dhuha ayat 5–11'],
                ['Ummi 5 hal 21–35', 'Al-Lail'],
                ['Ummi 5 hal 36–40', 'Asy-Syam'],
                ['Ummi 6 hal 1–10', 'Al-Balad ayat 1–14'],
                ['Ummi 6 hal 11–30', 'Al-Balad ayat 15–20, Al-Fajr ayat 1–23'],
                ['Ummi 6 hal 31–40', 'Al-Fajr ayat 24–30'],
                ['Ummi 6 hal 31–40', 'Al-Fajr ayat 24–30'],
            ],
            'Tsaalits' => [
                ["Waqof Ibtida' Juz 1–15", 'Al-Ghosiyah ayat 1–10'],
                ["Waqof Ibtida' Juz 1–15", 'Al-Ghosiyah ayat 11–26'],
                ["Waqof Ibtida' Juz 1–15", "Al-A'la ayat 1–14"],
                ["Waqof Ibtida' Juz 1–15", "Al-A'la ayat 15–17 dan Ath-Thoriq ayat 1–12"],
                ["Waqof Ibtida' Juz 1–15", 'Ath-Thoriq ayat 13–19'],
                ["Waqof Ibtida' Juz 1–15", 'Ath-Thoriq ayat 13–19'],
                ['Ghorib Juz 16–30', 'Al-Buruj'],
                ['Ghorib Juz 16–30', 'Al-Insyiqoq ayat 1–12'],
                [null, 'Al-Insyiqoq ayat 13–25'],
                [null, 'Al-Muthoffifin ayat 1–28'],
                [null, 'Al-Muthoffifin ayat 29–36'],
                [null, 'Al Infithor ayat 1-12'],
            ],
            "Raabi'" => [
                ['Tajwid', 'Al-Infithar'],
                ['Tajwid', 'Al-Infithar ayat 13–19 dan At-Takwir ayat 1–10'],
                ['Tajwid', 'At-Takwir ayat 11–29'],
                ['Tajwid', 'Abasa ayat 1–28'],
                ['Tajwid', 'Abasa ayat 29–42'],
                ['Tajwid', 'Abasa ayat 29–42'],
                ['Penguatan Ghorib Tajwid 1', "An-Nazi'at ayat 1–27"],
                ['Penguatan Ghorib Tajwid 1', "An-Nazi'at ayat 28–46"],
                ['Penguatan Ghorib Tajwid 1', 'An-Naba ayat 1–12'],
                ['Penguatan Ghorib Tajwid 1', 'An-Naba ayat 13–35'],
                ['Penguatan Ghorib Tajwid 1', 'An-Naba ayat 36–40'],
                ['Penguatan Ghorib Tajwid 1', 'An-Naba ayat 36–40'],
            ],
            'Khaamis' => [
                ['Penguatan Ghorib Tajwid 2', 'Al-Mulk'],
                ['Penguatan Ghorib Tajwid 2', 'Al-Qalam dan Al-Haqqah ayat 1–17'],
                ['Penguatan Ghorib Tajwid 2', 'Al-Haqqah ayat 18–52 dan Al-Ma\'arij ayat 1–22'],
                ['Penguatan Ghorib Tajwid 2', "Al-Ma'arij ayat 23–44 dan Nuh"],
                ['Penguatan Ghorib Tajwid 2', 'Al-Jin'],
                ['Penguatan Ghorib Tajwid 2', 'Al-Jin'],
                ['Penguatan Ghorib dan Tajwid 3 + Munaqosyah', 'Al-Muzzammil'],
                ['Penguatan Ghorib dan Tajwid 3 + Munaqosyah', 'Al-Muddatstsir'],
                [null, 'Al-Qiyamah'],
                [null, 'Al-Insan dan Al-Mursalat ayat 1–25'],
                [null, 'Al-Mursalat ayat 26–50'],
                [null, 'Al-Mursalat ayat 26–50'],
            ],
            'Saadis' => [
                [null, 'QS Al-Fatihah; QS Al-Baqarah ayat 2–29'],
                [null, 'QS Al-Baqarah ayat 30–61'],
                [null, 'QS Al-Baqarah ayat 62–88'],
                [null, 'QS Al-Baqarah ayat 89–112'],
                [null, 'QS Al-Baqarah ayat 113–141'],
                [null, 'QS Al-Baqarah ayat 113–141'],
                [null, 'QS Al-Baqarah ayat 142–176'],
                [null, 'QS Al-Baqarah ayat 177–186'],
                [null, 'QS Al-Baqarah ayat 187–202'],
                [null, 'QS Al-Baqarah ayat 203–245'],
                [null, 'QS Al-Baqarah ayat 246–252'],
                [null, 'QS Al-Baqarah ayat 246–252'],
            ],
        ];

        foreach ($grades as $grade => $rows) {
            foreach ($rows as $i => [$tahsin, $tahfidz]) {
                QuranCurriculum::query()->updateOrCreate(
                    [
                        'grade_order' => QuranCurriculum::gradeOrder($grade),
                        'month_order' => $i + 1,
                    ],
                    [
                        'grade' => $grade,
                        'month' => $months[$i],
                        'tahsin' => $tahsin,
                        'tahfidz' => $tahfidz,
                    ],
                );
            }
        }
    }
}
