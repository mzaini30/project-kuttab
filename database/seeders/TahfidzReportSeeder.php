<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\TahfidzReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class TahfidzReportSeeder extends Seeder
{
    /**
     * Rapot Tahfidz (capaian hafalan Juz 30) semua santri.
     */
    public function run(): void
    {
        $tutor = User::where('email', 'sari.tutor@homeschooling.test')->first();
        $year = (int) now()->year;
        $academicYear = ($year - 1) . '/' . $year;

        // Sebagian surah Juz 30 sebagai capaian bertahap.
        $surahs = [
            ['An-Naba', 40], ['An-Nazi\'at', 46], ['Abasa', 42], ['At-Takwir', 29],
            ['Al-Infitar', 19], ['Al-Muthaffifin', 36], ['Al-Insyiqaq', 25], ['Al-Buruj', 22],
        ];
        $predikats = ['Mumtaz', 'Jayyid Jiddan', 'Jayyid'];
        $murojaah = ['lancar', 'cukup', 'kurang'];

        Student::all()->each(function (Student $student) use ($tutor, $academicYear, $surahs, $predikats, $murojaah) {
            // Jumlah surah dihafal 1-4 tergantung santri.
            $count = ($student->id % 4) + 1;
            $totalJuz = round($count * 0.6, 2);

            $report = TahfidzReport::firstOrCreate(
                ['student_id' => $student->id, 'semester' => 1, 'academic_year' => $academicYear],
                [
                    'total_juz' => $totalJuz,
                    'note' => 'Tingkatkan murojaah agar hafalan semakin kuat.',
                    'created_by' => $tutor?->id,
                ],
            );

            if ($report->details()->exists()) {
                return;
            }

            for ($n = 0; $n < $count; $n++) {
                [$surah, $lastAyah] = $surahs[$n];
                $report->details()->create([
                    'surah' => $surah,
                    'juz' => 30,
                    'from_ayah' => 1,
                    'to_ayah' => $lastAyah,
                    'predikat' => $predikats[($student->id + $n) % count($predikats)],
                    'murojaah_status' => $murojaah[($student->id + $n) % count($murojaah)],
                ]);
            }
        });
    }
}
