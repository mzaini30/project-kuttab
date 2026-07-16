<?php

namespace Database\Seeders;

use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReportCardSeeder extends Seeder
{
    /**
     * Rapot akademik semester ganjil untuk seluruh santri.
     */
    public function run(): void
    {
        $tutor = User::where('email', 'budi.tutor@homeschooling.test')->first();
        $subjects = Subject::all();
        $year = (int) now()->year;
        $academicYear = ($year - 1) . '/' . $year;

        Student::all()->each(function (Student $student) use ($tutor, $subjects, $academicYear) {
            $report = ReportCard::firstOrCreate(
                ['student_id' => $student->id, 'semester' => 1, 'academic_year' => $academicYear],
                [
                    'homeroom_note' => 'Terus tingkatkan semangat belajar dan kedisiplinan.',
                    'created_by' => $tutor?->id,
                ],
            );

            foreach ($subjects as $j => $subject) {
                // Skor deterministik 75-95 berdasarkan id santri & mapel.
                $score = 75 + (($student->id * 7 + $j * 5) % 21);
                Grade::firstOrCreate(
                    ['report_card_id' => $report->id, 'subject_id' => $subject->id],
                    ['score' => $score, 'note' => $score >= 85 ? 'Sangat Baik' : 'Baik'],
                );
            }
        });
    }
}
