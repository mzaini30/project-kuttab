<?php

namespace Database\Seeders;

use App\Models\FeeType;
use Illuminate\Database\Seeder;

class FeeTypeSeeder extends Seeder
{
    /**
     * Jenis biaya (SPP bulanan + biaya sekali/agenda).
     */
    public function run(): void
    {
        $types = [
            ['SPP Bulanan', 150000, true, 'Iuran bulanan santri.'],
            ['Uang Pendaftaran', 500000, false, 'Biaya pendaftaran santri baru (sekali).'],
            ['Seragam', 350000, false, 'Biaya seragam santri.'],
            ['Kegiatan / Study Tour', 200000, false, 'Biaya kegiatan/agenda tertentu.'],
        ];

        foreach ($types as [$name, $amount, $recurring, $desc]) {
            FeeType::firstOrCreate(
                ['name' => $name],
                ['default_amount' => $amount, 'is_recurring' => $recurring, 'description' => $desc],
            );
        }
    }
}
