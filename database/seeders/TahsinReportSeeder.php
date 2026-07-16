<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\TahsinAssessment;
use App\Models\TahsinReport;
use App\Models\User;
use App\Support\QuranPredikat;
use Illuminate\Database\Seeder;

class TahsinReportSeeder extends Seeder
{
    /**
     * Rapot Al-Qur'an Tahsin (aspek Makhraj/Tajwid/Kelancaran/Adab) semua santri.
     */
    public function run(): void
    {
        $tutor = User::where('email', 'sari.tutor@homeschooling.test')->first();
        $coordinator = User::where('email', 'sari.tutor@homeschooling.test')->first();
        $teacher = User::where('email', 'rahman.tutor@homeschooling.test')->first();
        $year = (int) now()->year;
        $academicYear = ($year - 1).'/'.$year;

        Student::all()->each(function (Student $student) use ($tutor, $coordinator, $teacher, $academicYear) {
            $jilid = ($student->id % 6) + 1;
            $level = 'UMMI '.$jilid;

            $report = TahsinReport::firstOrCreate(
                ['student_id' => $student->id, 'semester' => 1, 'academic_year' => $academicYear],
                [
                    'level' => $level,
                    'note' => 'Terus perbaiki makhraj dan jaga kelancaran bacaan.',
                    'created_by' => $tutor?->id,
                    'quran_coordinator_id' => $coordinator?->id,
                    'quran_teacher_id' => $teacher?->id,
                ],
            );

            if ($report->assessments()->exists()) {
                return;
            }

            // Target & pencapaian per aspek (pola "UMMI n Halaman x").
            $targetHal = 20 + ($student->id % 6) * 4;
            $capaiHal = $targetHal - ($student->id % 5);
            $meta = [
                'Adab' => [null, null, 'Adab ananda saat tahsin baik, tetap jaga fokus saat menyimak bacaan teman.'],
                'Tajwid' => ["UMMI {$jilid} Halaman {$targetHal}", "UMMI {$jilid} Hal {$capaiHal}", 'Perhatikan panjang-pendek dan makhraj huruf, perbanyak latihan di rumah.'],
                'Kelancaran' => ["UMMI {$jilid} Halaman {$targetHal}", "UMMI {$jilid} Hal {$capaiHal}", 'Latih membaca satu nafas agar bacaan lebih lancar dan tartil.'],
                'Makhraj' => [null, null, 'Pengucapan huruf semakin baik, konsisten dalam melafalkan.'],
            ];

            foreach (TahsinAssessment::aspectOptions() as $k => $aspect) {
                $score = 78 + (($student->id * 5 + $k * 4) % 18);
                [$target, $achievement, $note] = $meta[$aspect] ?? [null, null, null];
                $report->assessments()->create([
                    'aspect' => $aspect,
                    'target' => $target,
                    'achievement' => $achievement,
                    'score' => $score,
                    'predikat' => QuranPredikat::labelFor($score),
                    'note' => $note,
                ]);
            }
        });
    }
}
