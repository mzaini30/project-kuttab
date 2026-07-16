<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * 20 santri tersebar di 2 kampus. Sebagian ditautkan ke akun orang tua
     * (parent_student) — pasangan berurutan dianggap kakak-beradik.
     */
    public function run(): void
    {
        $jakarta = Campus::where('name', 'Rumah Belajar Cendekia')->first();
        $bandung = Campus::where('name', 'Rumah Belajar Nusantara')->first();
        $year = (int) now()->year;

        // [nama, panggilan, gender, kelas]
        $data = [
            ['Dina Ramadhani', 'Dina', 'P', 3],
            ['Eko Prasetyo', 'Eko', 'L', 5],
            ['Fajar Nugroho', 'Fajar', 'L', 2],
            ['Siti Aisyah', 'Siti', 'P', 4],
            ['Umar Faruq', 'Umar', 'L', 3],
            ['Aisyah Putri', 'Aisyah', 'P', 1],
            ['Muhammad Fadhil', 'Fadhil', 'L', 6],
            ['Fatimah Azzahra', 'Fatimah', 'P', 2],
            ['Rizky Aditya', 'Rizky', 'L', 4],
            ['Khadijah Salma', 'Khadijah', 'P', 5],
            ['Ibrahim Malik', 'Ibrahim', 'L', 1],
            ['Nabila Zahra', 'Nabila', 'P', 3],
            ['Yusuf Abdullah', 'Yusuf', 'L', 2],
            ['Maryam Hanifah', 'Maryam', 'P', 4],
            ['Zaid Anwar', 'Zaid', 'L', 6],
            ['Salsabila Aulia', 'Salsabila', 'P', 3],
            ['Ahmad Zaki', 'Ahmad', 'L', 5],
            ['Aliya Rahma', 'Aliya', 'P', 1],
            ['Zahra Kamila', 'Zahra', 'P', 4],
            ['Rafi Ahmad', 'Rafi', 'L', 2],
        ];

        $classByGrade = fn (int $g): string => match (true) {
            $g <= 2 => 'Kuttab Awwal',
            $g <= 4 => 'Kuttab Tsani',
            default => 'Kuttab Tsalis',
        };

        $students = [];
        foreach ($data as $i => [$name, $nickname, $gender, $grade]) {
            // Pasangan berurutan berbagi kampus (kakak-beradik satu kampus).
            $campus = intdiv($i, 2) % 2 === 0 ? $jakarta : $bandung;
            $age = $grade + 6;

            $students[$i] = Student::firstOrCreate(
                ['nis' => '2024' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'campus_id' => $campus->id,
                    'nik' => '3171' . str_pad((string) (10000000000 + $i * 137), 12, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'nickname' => $nickname,
                    'gender' => $gender,
                    'birth_date' => Carbon::create($year - $age, ($i % 12) + 1, (($i * 3) % 27) + 1),
                    'grade_level' => $grade,
                    'kuttab' => $classByGrade($grade),
                    'address' => $campus->address,
                    'previous_school' => $grade > 1 ? 'TK/SD sebelumnya' : null,
                    'registration_class' => $classByGrade($grade),
                    'registered_at' => now()->subMonths(6)->addDays($i),
                    'status' => 'active',
                ],
            );
        }

        // Tautkan akun orang tua ke anak-anaknya (parent_student).
        $andi = User::where('email', 'andi.parent@homeschooling.test')->first();
        $rina = User::where('email', 'rina.parent@homeschooling.test')->first();
        $hasan = User::where('email', 'hasan.parent@homeschooling.test')->first();

        $andi?->children()->syncWithoutDetaching([$students[0]->id, $students[1]->id]);
        $rina?->children()->syncWithoutDetaching([$students[2]->id, $students[3]->id]);
        $hasan?->children()->syncWithoutDetaching([$students[4]->id]);
    }
}
