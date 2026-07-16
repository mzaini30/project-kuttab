<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\TahsinAssessment;
use App\Models\TahsinReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class TahsinReportSeeder extends Seeder
{
    /**
     * Rapot Al-Qur'an Tahsin (aspek Makhraj/Tajwid/Kelancaran/Adab) semua santri.
     */
    public function run(): void
    {
        $tutor = User::where('email', 'sari.tutor@homeschooling.test')->first();
        $year = (int) now()->year;
        $academicYear = ($year - 1) . '/' . $year;

        Student::all()->each(function (Student $student) use ($tutor, $academicYear) {
            $level = 'Jilid ' . (($student->id % 6) + 1);

            $report = TahsinReport::firstOrCreate(
                ['student_id' => $student->id, 'semester' => 1, 'academic_year' => $academicYear],
                [
                    'level' => $level,
                    'note' => 'Terus perbaiki makhraj dan jaga kelancaran bacaan.',
                    'created_by' => $tutor?->id,
                ],
            );

            if ($report->assessments()->exists()) {
                return;
            }

            foreach (TahsinAssessment::aspectOptions() as $k => $aspect) {
                $score = 78 + (($student->id * 5 + $k * 4) % 18);
                $report->assessments()->create([
                    'aspect' => $aspect,
                    'score' => $score,
                    'predikat' => $score >= 85 ? 'Mumtaz' : 'Jayyid',
                ]);
            }
        });
    }
}
