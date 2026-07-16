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
     * Jadwal belajar per kampus + peserta + contoh absensi.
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
        $today = Schedule::create([
            'subject_id' => $math->id, 'tutor_id' => $budi->id, 'campus_id' => $jakarta->id,
            'title' => 'Matematika - Perkalian', 'type' => 'offline',
            'start_time' => now()->setTime(9, 0), 'end_time' => now()->setTime(10, 0),
        ]);
        $today->students()->attach($jakartaStudents->take(6));

        // Jadwal hari ini — Bandung (PAI)
        $todayPai = Schedule::create([
            'subject_id' => $pai->id, 'tutor_id' => $sari->id, 'campus_id' => $bandung->id,
            'title' => 'PAI - Menghafal Surat Pendek', 'type' => 'offline',
            'start_time' => now()->setTime(13, 0), 'end_time' => now()->setTime(14, 0),
        ]);
        $todayPai->students()->attach($bandungStudents->take(6));

        // Jadwal besok — Jakarta (IPA, online)
        $tomorrow = Schedule::create([
            'subject_id' => $science->id, 'tutor_id' => $budi->id, 'campus_id' => $jakarta->id,
            'title' => 'IPA - Fotosintesis', 'type' => 'online',
            'start_time' => now()->addDay()->setTime(10, 0), 'end_time' => now()->addDay()->setTime(11, 0),
            'link' => 'https://meet.example.com/ipa',
        ]);
        $tomorrow->students()->attach($jakartaStudents->take(6));

        // Contoh absensi untuk jadwal hari ini (Jakarta)
        $admin = User::where('email', 'admin@homeschooling.test')->first();
        $statuses = ['present', 'present', 'sick', 'permit', 'present', 'absent'];
        foreach ($jakartaStudents->take(6)->values() as $idx => $studentId) {
            Attendance::create([
                'schedule_id' => $today->id,
                'student_id' => $studentId,
                'submitted_by' => $admin->id,
                'status' => $statuses[$idx] ?? 'present',
                'notes' => 'Presensi otomatis (seeder).',
            ]);
        }
    }
}
