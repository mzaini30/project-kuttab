<?php

namespace Database\Seeders;

use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class RombelSeeder extends Seeder
{
    /**
     * Rombongan Belajar dibentuk otomatis dari santri yang ada: satu rombel
     * per kombinasi kampus + kelas. Wali kelas & pendamping dirotasi dari
     * daftar tutor.
     *
     * Idempoten: rombel dicari lewat (kampus, tahun ajaran, kode) dan anggota
     * dipasang dengan syncWithoutDetaching.
     */
    private const LEVEL_BY_GRADE = [
        1 => 'Awwal',
        2 => 'Tsaani',
        3 => 'Tsaalits',
        4 => "Raabi'",
        5 => 'Khaamis',
        6 => 'Saadis',
    ];

    public function run(): void
    {
        $tutors = User::where('role', 'tutor')->orderBy('id')->get();

        if ($tutors->isEmpty()) {
            return;
        }

        $year = (int) now()->year;
        $academicYear = ($year - 1).'/'.$year;

        // Kelompokkan santri: kampus → kelas.
        $groups = Student::with('campus')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Student $s): string => $s->campus_id.'-'.$s->grade_level);

        $index = 0;

        foreach ($groups as $students) {
            /** @var Collection<int, Student> $students */
            $first = $students->first();
            $grade = (int) $first->grade_level;

            // Kode kelas: angka kelas + huruf urutan kampus (1A, 1B, 2A, ...).
            $suffix = chr(65 + ($this->campusOrder($first->campus_id) % 26));

            $rombel = Rombel::firstOrCreate(
                [
                    'campus_id' => $first->campus_id,
                    'academic_year' => $academicYear,
                    'code' => $grade.$suffix,
                ],
                [
                    'level' => self::LEVEL_BY_GRADE[$grade] ?? 'Awwal',
                    'paralel' => Rombel::PARALELS[$index % count(Rombel::PARALELS)],
                    'homeroom_teacher_id' => $tutors[$index % $tutors->count()]->id,
                    'assistant_teacher_id' => $tutors[($index + 1) % $tutors->count()]->id,
                ],
            );

            // Nomor absen mengikuti urutan nama.
            $members = [];
            foreach ($students->values() as $i => $student) {
                $members[$student->id] = ['roll_number' => $i + 1];
            }

            $rombel->students()->syncWithoutDetaching($members);

            $index++;
        }
    }

    /**
     * Urutan kampus (0, 1, 2, ...) agar kode rombel konsisten antar-kampus.
     */
    private function campusOrder(int $campusId): int
    {
        static $order = null;

        $order ??= Student::query()
            ->distinct()
            ->orderBy('campus_id')
            ->pluck('campus_id')
            ->flip()
            ->all();

        return $order[$campusId] ?? 0;
    }
}
