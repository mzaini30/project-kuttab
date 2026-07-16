<?php

namespace Database\Seeders;

use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class ReportCardSeeder extends Seeder
{
    /**
     * Rapot akademik semester ganjil (MID + Semester) untuk seluruh santri.
     */
    public function run(): void
    {
        $tutor = User::where('email', 'budi.tutor@homeschooling.test')->first();
        $principal = User::where('email', 'admin@homeschooling.test')->first();
        // Hanya mapel akademik berkategori yang masuk rapot (bukan mapel jadwal stub).
        $subjects = Subject::whereNotNull('category')->ordered()->get();
        $year = (int) now()->year;
        $academicYear = ($year - 1).'/'.$year;

        Student::all()->each(function (Student $student) use ($tutor, $principal, $subjects, $academicYear) {
            // Rapot MID: hanya nilai + catatan wali kelas (tanpa absensi/kenaikan).
            $mid = ReportCard::firstOrCreate(
                ['student_id' => $student->id, 'semester' => 1, 'academic_year' => $academicYear, 'type' => 'mid'],
                [
                    'kuttab' => $student->kuttab,
                    'homeroom_note' => 'Ananda memiliki kemampuan yang baik saat belajar di kelas dan bersemangat mengerjakan tugas. Tingkatkan kembali kemandirian membaca dan menulis serta adab bermajelisnya. Barokallahu fiik.',
                    'homeroom_teacher_id' => $tutor?->id,
                    'created_by' => $tutor?->id,
                ],
            );
            $this->seedGrades($mid, $subjects, $student, offset: -3);

            // Rapot Semester (Leger): nilai + absensi + kenaikan + 2 penandatangan.
            $semester = ReportCard::firstOrCreate(
                ['student_id' => $student->id, 'semester' => 1, 'academic_year' => $academicYear, 'type' => 'semester'],
                [
                    'kuttab' => $student->kuttab,
                    'homeroom_note' => 'Terus tingkatkan semangat belajar dan kedisiplinan.',
                    'principal_note' => 'Pertahankan adab dan istiqomah dalam menuntut ilmu.',
                    'sick_days' => $student->id % 3,
                    'permit_days' => $student->id % 2,
                    'absent_days' => 0,
                    'homeroom_teacher_id' => $tutor?->id,
                    'principal_id' => $principal?->id,
                    'created_by' => $tutor?->id,
                ],
            );
            $this->seedGrades($semester, $subjects, $student);

            // Keputusan kenaikan berdasarkan rata-rata nilai (khusus rapot semester).
            $semester->update([
                'promotion_status' => $semester->average_score >= 70 ? 'naik' : 'tinggal',
            ]);
        });
    }

    /**
     * Isi nilai per mata pelajaran untuk sebuah rapot.
     *
     * @param  Collection<int, Subject>  $subjects
     */
    private function seedGrades(ReportCard $report, $subjects, Student $student, int $offset = 0): void
    {
        foreach ($subjects as $j => $subject) {
            // Skor deterministik 75-95 (MID sedikit lebih rendah dari semester).
            $score = min(100, max(60, 75 + (($student->id * 7 + $j * 5) % 21) + $offset));
            Grade::firstOrCreate(
                ['report_card_id' => $report->id, 'subject_id' => $subject->id],
                ['score' => $score, 'note' => $score >= 85 ? 'Sangat Baik' : 'Baik'],
            );
        }
    }
}
