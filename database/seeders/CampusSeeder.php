<?php

namespace Database\Seeders;

use App\Models\Campus;
use Illuminate\Database\Seeder;

class CampusSeeder extends Seeder
{
    /**
     * Kampus / rumah belajar.
     */
    public function run(): void
    {
        $campuses = [
            ['Rumah Belajar Cendekia', 'Jl. Melati No. 10, Jakarta Selatan', '02177001100', 'Ustadz Budi'],
            ['Rumah Belajar Nusantara', 'Jl. Dago No. 25, Bandung', '02277002200', 'Ustadzah Sari'],
        ];

        foreach ($campuses as [$name, $address, $phone, $head]) {
            Campus::firstOrCreate(
                ['name' => $name],
                ['address' => $address, 'phone' => $phone, 'head_name' => $head],
            );
        }
    }
}
