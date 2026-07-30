<?php

namespace Database\Seeders;

use App\Models\Bill;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class BillSeeder extends Seeder
{
    /**
     * Tagihan santri: Uang Pendaftaran (lunas), SPP bulan 1-3
     * (Jan & Feb lunas, Maret belum), dan biaya agenda untuk sebagian santri.
     */
    public function run(): void
    {
        $year = (int) now()->year;
        $admin = User::where('email', 'admin@homeschooling.test')->first();

        $spp = FeeType::firstOrCreate(['name' => 'SPP Bulanan'], ['default_amount' => 150000, 'is_recurring' => true]);
        $daftar = FeeType::firstOrCreate(['name' => 'Uang Pendaftaran'], ['default_amount' => 500000, 'is_recurring' => false]);
        $kegiatan = FeeType::firstOrCreate(['name' => 'Kegiatan / Study Tour'], ['default_amount' => 200000, 'is_recurring' => false]);

        Student::all()->each(function (Student $student, int $i) use ($year, $admin, $spp, $daftar, $kegiatan) {
            // Uang pendaftaran (lunas saat masuk)
            Bill::firstOrCreate(
                ['student_id' => $student->id, 'fee_type_id' => $daftar->id, 'period_month' => null, 'period_year' => null, 'title' => 'Uang Pendaftaran'],
                ['amount' => 500000, 'status' => 'paid', 'paid_at' => now()->subMonths(6), 'method' => 'transfer', 'recorded_by' => $admin->id],
            );

            // SPP bulan 1-3
            foreach ([1, 2, 3] as $month) {
                Bill::firstOrCreate(
                    ['student_id' => $student->id, 'fee_type_id' => $spp->id, 'period_month' => $month, 'period_year' => $year],
                    [
                        'amount' => 150000,
                        'status' => $month < 3 ? 'paid' : 'unpaid',
                        'due_date' => now()->setDate($year, $month, 10),
                        'paid_at' => $month < 3 ? now()->setDate($year, $month, 5) : null,
                        'method' => $month < 3 ? 'transfer' : null,
                        'recorded_by' => $month < 3 ? $admin->id : null,
                    ],
                );
            }

            // Biaya agenda untuk 1 dari tiap 3 santri
            if ($i % 3 === 0) {
                Bill::firstOrCreate(
                    ['student_id' => $student->id, 'fee_type_id' => $kegiatan->id, 'title' => 'Study Tour Kebun Raya'],
                    ['amount' => 200000, 'status' => 'unpaid', 'due_date' => now()->addWeeks(2)],
                );
            }
        });
    }
}
