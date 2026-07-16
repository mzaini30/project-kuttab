<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Models\FeeType;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateMonthlySpp extends Command
{
    /**
     * billing:generate-spp            -> buat SPP 12 bulan tahun berjalan
     * billing:generate-spp 2026       -> buat SPP 12 bulan tahun 2026
     * billing:generate-spp --month=8  -> buat SPP hanya bulan 8 tahun berjalan
     */
    protected $signature = 'billing:generate-spp
                            {year? : Tahun periode (default: tahun berjalan)}
                            {--month= : Buat hanya untuk 1 bulan tertentu (1-12)}
                            {--amount= : Nominal SPP (default: dari jenis biaya)}';

    protected $description = 'Buat tagihan SPP bulanan (status belum bayar) untuk seluruh santri aktif.';

    /**
     * Idempoten: memakai unique constraint bills (student, fee_type, month, year),
     * sehingga aman dijalankan berulang tanpa menduplikasi tagihan.
     */
    public function handle(): int
    {
        $year = (int) ($this->argument('year') ?: now()->year);
        $months = $this->option('month')
            ? [(int) $this->option('month')]
            : range(1, 12);

        $feeType = FeeType::firstOrCreate(
            ['name' => 'SPP Bulanan'],
            ['is_recurring' => true, 'default_amount' => 150000, 'description' => 'Iuran bulanan santri.'],
        );

        $amount = (int) ($this->option('amount') ?: $feeType->default_amount ?: 150000);

        $students = Student::where('status', 'active')->get();
        $created = 0;

        foreach ($students as $student) {
            foreach ($months as $month) {
                $bill = Bill::firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'fee_type_id' => $feeType->id,
                        'period_month' => $month,
                        'period_year' => $year,
                    ],
                    [
                        'amount' => $amount,
                        'status' => 'unpaid',
                        'due_date' => Carbon::create($year, $month, 10),
                    ],
                );

                if ($bill->wasRecentlyCreated) {
                    $created++;
                }
            }
        }

        $this->info("SPP {$year}: {$created} tagihan baru dibuat untuk {$students->count()} santri aktif.");

        return self::SUCCESS;
    }
}
