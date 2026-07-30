<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\TahfidzReport;
use App\Models\User;
use App\Support\QuranPredikat;
use Illuminate\Database\Seeder;

class TahfidzReportSeeder extends Seeder
{
    /**
     * Rapot Tahfidz (capaian hafalan Juz 30) semua santri.
     */
    public function run(): void
    {
        $tutor = User::where('email', 'sari.tutor@homeschooling.test')->first();
        $coordinator = User::where('email', 'sari.tutor@homeschooling.test')->first();
        $examiner = User::where('email', 'rahman.tutor@homeschooling.test')->first();
        $year = (int) now()->year;
        $academicYear = ($year - 1).'/'.$year;

        // Sebagian surah Juz 30 sebagai capaian bertahap.
        $surahs = [
            ['An-Naba', 40], ['An-Nazi\'at', 46], ['Abasa', 42], ['At-Takwir', 29],
            ['Al-Infitar', 19], ['Al-Muthaffifin', 36], ['Al-Insyiqaq', 25], ['Al-Buruj', 22],
        ];
        $murojaah = ['lancar', 'cukup', 'kurang'];

        Student::all()->each(function (Student $student) use ($tutor, $coordinator, $examiner, $academicYear, $surahs, $murojaah) {
            // Jumlah surah dihafal 1-4 tergantung santri.
            $count = ($student->id % 4) + 1;
            $totalJuz = round($count * 0.6, 2);
            $status = $totalJuz >= 2 ? 'terlampaui' : ($totalJuz >= 1 ? 'tercapai' : 'belum');

            $report = TahfidzReport::firstOrCreate(
                ['student_id' => $student->id, 'semester' => 1, 'academic_year' => $academicYear],
                [
                    'total_juz' => (string) $totalJuz,
                    'juziyah' => 'Juz 30',
                    'target' => 'Juz 30 (An-Naba - '.$surahs[$count - 1][0].')',
                    'achievement' => $count.' surah Juz 30',
                    'status' => $status,
                    'note' => 'Tingkatkan murojaah agar hafalan semakin kuat.',
                    'created_by' => $tutor?->id,
                    'quran_coordinator_id' => $coordinator?->id,
                    'examiner_id' => $examiner?->id,
                ],
            );

            if ($report->details()->exists()) {
                return;
            }

            for ($n = 0; $n < $count; $n++) {
                [$surah, $lastAyah] = $surahs[$n];
                $score = 80 + (($student->id * 3 + $n * 7) % 20);
                $report->details()->create([
                    'surah' => $surah,
                    'juz' => 30,
                    'from_ayah' => 1,
                    'to_ayah' => $lastAyah,
                    'score' => $score,
                    'predikat' => QuranPredikat::labelFor($score),
                    'murojaah_status' => $murojaah[($student->id + $n) % count($murojaah)],
                    'sort_order' => $n + 1,
                ]);
            }
        });
    }
}
