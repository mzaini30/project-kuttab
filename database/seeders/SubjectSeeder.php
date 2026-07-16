<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Mata pelajaran (konteks SD / Kuttab).
     */
    public function run(): void
    {
        $subjects = [
            ['Matematika', 'Matematika dasar SD.'],
            ['IPA', 'Ilmu Pengetahuan Alam.'],
            ['Bahasa Indonesia', 'Membaca & menulis.'],
            ['Pendidikan Agama Islam', 'PAI & Budi Pekerti.'],
        ];

        foreach ($subjects as [$name, $description]) {
            Subject::firstOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
