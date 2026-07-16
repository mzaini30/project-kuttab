<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Campus;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    /**
     * Jadwal belajar per kampus + peserta + contoh absensi. Idempoten:
     * jadwal di-key pada (judul, kampus, tutor); peserta & absensi memakai
     * sync/firstOrCreate agar aman dijalankan berulang.
     */
    public function run(): void
    {
        $jakarta = Campus::where('name', 'Rumah Belajar Cendekia')->first();
        $bandung = Campus::where('name', 'Rumah Belajar Nusantara')->first();
        $budi = User::where('email', 'budi.tutor@homeschooling.test')->first();
        $sari = User::where('email', 'sari.tutor@homeschooling.test')->first();

        $math = Subject::where('name', 'Matematika')->first();
        $science = Subject::where('name', 'IPA')->first();
        $pai = Subject::where('name', 'Pendidikan Agama Islam')->first();

        $jakartaStudents = Student::where('campus_id', $jakarta->id)->pluck('id');
        $bandungStudents = Student::where('campus_id', $bandung->id)->pluck('id');

        // Jadwal hari ini — Jakarta (Matematika)
        $today = Schedule::firstOrCreate(
            ['title' => 'Matematika - Perkalian', 'campus_id' => $jakarta->id, 'tutor_id' => $budi->id],
            ['subject_id' => $math->id, 'type' => 'offline', 'start_time' => now()->setTime(9, 0), 'end_time' => now()->setTime(10, 0)],
        );
        $today->students()->syncWithoutDetaching($jakartaStudents->take(6));

        // Jadwal hari ini — Bandung (PAI)
        $todayPai = Schedule::firstOrCreate(
            ['title' => 'PAI - Menghafal Surat Pendek', 'campus_id' => $bandung->id, 'tutor_id' => $sari->id],
            ['subject_id' => $pai->id, 'type' => 'offline', 'start_time' => now()->setTime(13, 0), 'end_time' => now()->setTime(14, 0)],
        );
        $todayPai->students()->syncWithoutDetaching($bandungStudents->take(6));

        // Jadwal besok — Jakarta (IPA, online)
        $tomorrow = Schedule::firstOrCreate(
            ['title' => 'IPA - Fotosintesis', 'campus_id' => $jakarta->id, 'tutor_id' => $budi->id],
            [
                'subject_id' => $science->id, 'type' => 'online',
                'start_time' => now()->addDay()->setTime(10, 0), 'end_time' => now()->addDay()->setTime(11, 0),
                'link' => 'https://meet.example.com/ipa',
            ],
        );
        $tomorrow->students()->syncWithoutDetaching($jakartaStudents->take(6));

        // Contoh absensi untuk jadwal hari ini (Jakarta)
        $admin = User::where('email', 'admin@homeschooling.test')->first();
        $statuses = ['present', 'present', 'sick', 'permit', 'present', 'absent'];
        foreach ($jakartaStudents->take(6)->values() as $idx => $studentId) {
            Attendance::firstOrCreate(
                ['schedule_id' => $today->id, 'student_id' => $studentId],
                [
                    'submitted_by' => $admin->id,
                    'status' => $statuses[$idx] ?? 'present',
                    'notes' => 'Presensi otomatis (seeder).',
                ],
            );
        }
    }
}
