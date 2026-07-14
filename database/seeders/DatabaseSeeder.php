<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\Facility;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Schedule;
use App\Models\SppPayment;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Data contoh: pengguna, kampus/rumah belajar, siswa SD, jadwal,
     * SPP, sarpras, rapot, dan absensi.
     */
    public function run(): void
    {
        // ==================================================================
        // 1. PENGGUNA (yang bisa login): Admin, Tutor, Orang Tua
        // ==================================================================
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@homeschooling.test',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'phone' => '081200000001',
        ]);

        $tutorBudi = User::create([
            'name' => 'Ustadz Budi',
            'email' => 'budi.tutor@homeschooling.test',
            'password' => Hash::make('password'),
            'role' => 'tutor',
            'phone' => '081200000011',
        ]);

        $tutorSari = User::create([
            'name' => 'Ustadzah Sari',
            'email' => 'sari.tutor@homeschooling.test',
            'password' => Hash::make('password'),
            'role' => 'tutor',
            'phone' => '081200000012',
        ]);

        $parentAndi = User::create([
            'name' => 'Bapak Andi',
            'email' => 'andi.parent@homeschooling.test',
            'password' => Hash::make('password'),
            'role' => 'parent',
            'phone' => '081200000021',
        ]);

        $parentRina = User::create([
            'name' => 'Ibu Rina',
            'email' => 'rina.parent@homeschooling.test',
            'password' => Hash::make('password'),
            'role' => 'parent',
            'phone' => '081200000022',
        ]);

        // ==================================================================
        // 2. KAMPUS / RUMAH BELAJAR
        // ==================================================================
        $campusJakarta = Campus::create([
            'name' => 'Rumah Belajar Cendekia',
            'address' => 'Jl. Melati No. 10, Jakarta Selatan',
            'phone' => '02177001100',
            'head_name' => 'Ustadz Budi',
        ]);

        $campusBandung = Campus::create([
            'name' => 'Rumah Belajar Nusantara',
            'address' => 'Jl. Dago No. 25, Bandung',
            'phone' => '02277002200',
            'head_name' => 'Ustadzah Sari',
        ]);

        // ==================================================================
        // 3. MATA PELAJARAN (konteks SD)
        // ==================================================================
        $math = Subject::create(['name' => 'Matematika', 'description' => 'Matematika dasar SD.']);
        $science = Subject::create(['name' => 'IPA', 'description' => 'Ilmu Pengetahuan Alam.']);
        $indo = Subject::create(['name' => 'Bahasa Indonesia', 'description' => 'Membaca & menulis.']);
        $pai = Subject::create(['name' => 'Pendidikan Agama Islam', 'description' => 'PAI & Budi Pekerti.']);

        // ==================================================================
        // 4. SISWA / SANTRI (anak-anak SD) — terpisah dari akun pengguna
        // ==================================================================
        $dina = Student::create([
            'campus_id' => $campusJakarta->id,
            'nis' => '2024001',
            'name' => 'Dina Ramadhani',
            'nickname' => 'Dina',
            'gender' => 'P',
            'birth_date' => '2016-04-12',
            'grade_level' => 3,
            'address' => 'Jl. Kenanga No. 5, Jakarta',
            'status' => 'active',
        ]);

        $eko = Student::create([
            'campus_id' => $campusJakarta->id,
            'nis' => '2024002',
            'name' => 'Eko Prasetyo',
            'nickname' => 'Eko',
            'gender' => 'L',
            'birth_date' => '2014-09-30',
            'grade_level' => 5,
            'address' => 'Jl. Kenanga No. 5, Jakarta',
            'status' => 'active',
        ]);

        $fajar = Student::create([
            'campus_id' => $campusBandung->id,
            'nis' => '2024003',
            'name' => 'Fajar Nugroho',
            'nickname' => 'Fajar',
            'gender' => 'L',
            'birth_date' => '2017-01-20',
            'grade_level' => 2,
            'address' => 'Jl. Mawar No. 8, Bandung',
            'status' => 'active',
        ]);

        $siti = Student::create([
            'campus_id' => $campusBandung->id,
            'nis' => '2024004',
            'name' => 'Siti Aisyah',
            'nickname' => 'Siti',
            'gender' => 'P',
            'birth_date' => '2015-07-07',
            'grade_level' => 4,
            'address' => 'Jl. Mawar No. 8, Bandung',
            'status' => 'active',
        ]);

        // ==================================================================
        // 5. RELASI ORANG TUA <-> SISWA (pivot parent_student)
        //    - Bapak Andi : Dina & Eko
        //    - Ibu Rina   : Fajar & Siti
        // ==================================================================
        $parentAndi->children()->attach([$dina->id, $eko->id]);
        $parentRina->children()->attach([$fajar->id, $siti->id]);

        // ==================================================================
        // 6. JADWAL BELAJAR (+ peserta) — beberapa hari ini
        // ==================================================================
        $scheduleToday = Schedule::create([
            'subject_id' => $math->id,
            'tutor_id' => $tutorBudi->id,
            'campus_id' => $campusJakarta->id,
            'title' => 'Matematika - Perkalian',
            'type' => 'offline',
            'start_time' => now()->setTime(9, 0),
            'end_time' => now()->setTime(10, 0),
        ]);
        $scheduleToday->students()->attach([$dina->id, $eko->id]);

        $scheduleTodayPai = Schedule::create([
            'subject_id' => $pai->id,
            'tutor_id' => $tutorSari->id,
            'campus_id' => $campusBandung->id,
            'title' => 'PAI - Menghafal Surat Pendek',
            'type' => 'offline',
            'start_time' => now()->setTime(13, 0),
            'end_time' => now()->setTime(14, 0),
        ]);
        $scheduleTodayPai->students()->attach([$fajar->id, $siti->id]);

        $scheduleTomorrow = Schedule::create([
            'subject_id' => $science->id,
            'tutor_id' => $tutorBudi->id,
            'campus_id' => $campusJakarta->id,
            'title' => 'IPA - Fotosintesis',
            'type' => 'online',
            'start_time' => now()->addDay()->setTime(10, 0),
            'end_time' => now()->addDay()->setTime(11, 0),
            'link' => 'https://meet.example.com/ipa',
        ]);
        $scheduleTomorrow->students()->attach([$dina->id, $eko->id]);

        // ==================================================================
        // 7. ABSENSI / KEHADIRAN (untuk jadwal hari ini)
        // ==================================================================
        \App\Models\Attendance::create([
            'schedule_id' => $scheduleToday->id,
            'student_id' => $dina->id,
            'submitted_by' => $parentAndi->id,
            'status' => 'present',
            'notes' => 'Hadir tepat waktu, aktif berlatih perkalian.',
        ]);
        \App\Models\Attendance::create([
            'schedule_id' => $scheduleToday->id,
            'student_id' => $eko->id,
            'submitted_by' => $parentAndi->id,
            'status' => 'sick',
            'notes' => 'Izin sakit demam.',
        ]);

        // ==================================================================
        // 8. SPP — beberapa bulan (ada yang lunas & belum)
        // ==================================================================
        $students = [$dina, $eko, $fajar, $siti];
        $year = (int) now()->year;
        foreach ($students as $student) {
            foreach ([1, 2, 3] as $month) {
                SppPayment::create([
                    'student_id' => $student->id,
                    'period_month' => $month,
                    'period_year' => $year,
                    'amount' => 150000,
                    // Januari & Februari lunas, Maret belum
                    'status' => $month < 3 ? 'paid' : 'unpaid',
                    'paid_at' => $month < 3 ? now()->setDate($year, $month, 5) : null,
                    'method' => $month < 3 ? 'transfer' : null,
                    'recorded_by' => $admin->id,
                ]);
            }
        }

        // ==================================================================
        // 9. SARPRAS (Sarana & Prasarana) per kampus
        // ==================================================================
        $facilities = [
            [$campusJakarta, 'Meja Belajar', 'Furniture', 10, 'good'],
            [$campusJakarta, 'Kursi', 'Furniture', 20, 'good'],
            [$campusJakarta, 'Whiteboard', 'Alat Tulis', 2, 'good'],
            [$campusJakarta, 'Proyektor', 'Elektronik', 1, 'minor_damage'],
            [$campusBandung, 'Meja Belajar', 'Furniture', 8, 'good'],
            [$campusBandung, 'Rak Buku', 'Furniture', 3, 'good'],
            [$campusBandung, 'Laptop', 'Elektronik', 2, 'broken'],
        ];
        foreach ($facilities as [$campus, $name, $category, $qty, $condition]) {
            Facility::create([
                'campus_id' => $campus->id,
                'name' => $name,
                'category' => $category,
                'quantity' => $qty,
                'condition' => $condition,
                'acquired_date' => now()->subMonths(6),
            ]);
        }

        // ==================================================================
        // 10. RAPOT + NILAI (untuk Dina & Eko, semester ganjil)
        // ==================================================================
        $subjects = [$math, $science, $indo, $pai];
        $reportData = [
            [$dina, [85, 90, 88, 95]],
            [$eko, [78, 82, 80, 88]],
        ];
        foreach ($reportData as [$student, $scores]) {
            $report = ReportCard::create([
                'student_id' => $student->id,
                'semester' => 1,
                'academic_year' => ($year - 1) . '/' . $year,
                'homeroom_note' => 'Terus tingkatkan semangat belajar dan kedisiplinan.',
                'created_by' => $tutorBudi->id,
            ]);
            foreach ($subjects as $i => $subject) {
                Grade::create([
                    'report_card_id' => $report->id,
                    'subject_id' => $subject->id,
                    'score' => $scores[$i],
                    'note' => $scores[$i] >= 85 ? 'Sangat Baik' : 'Baik',
                ]);
            }
        }
    }
}
