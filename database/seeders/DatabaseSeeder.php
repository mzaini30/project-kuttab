<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Orkestrator seeder. Urutan mengikuti dependensi antar-tabel.
     */
    public function run(): void
    {
        $this->call([
            // Data master & akun
            UserSeeder::class,
            CampusSeeder::class,
            SubjectSeeder::class,
            FeeTypeSeeder::class,
            FacilityCategorySeeder::class,
            FacilitySeeder::class,

            // Kesiswaan
            StudentSeeder::class,       // 20 santri
            GuardianSeeder::class,      // Ayah & Ibu tiap santri

            // Aktivitas & keuangan
            ScheduleSeeder::class,      // Jadwal + peserta + absensi
            BillSeeder::class,          // Pendaftaran, SPP, agenda

            // Rapot (3 jenis)
            ReportCardSeeder::class,    // Akademik
            TahsinReportSeeder::class,  // Al-Qur'an Tahsin
            TahfidzReportSeeder::class, // Tahfidz
        ]);
    }
}
