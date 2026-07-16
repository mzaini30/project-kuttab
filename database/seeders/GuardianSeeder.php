<?php

namespace Database\Seeders;

use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Database\Seeder;

class GuardianSeeder extends Seeder
{
    /**
     * Data Ayah & Ibu untuk tiap santri (tabel guardians terpisah).
     * Bila santri punya akun orang tua tertaut, akun itu diisikan ke
     * guardian yang sesuai (user_id) memakai nama & no HP akun tersebut.
     */
    public function run(): void
    {
        $occupations = ['Karyawan Swasta', 'Wiraswasta', 'PNS', 'Guru', 'Pedagang', 'Petani'];
        $incomes = ['< 3.000.000', '3.000.000 - 5.000.000', '5.000.000 - 10.000.000', '> 10.000.000'];

        Student::with('parents')->get()->each(function (Student $student) use ($occupations, $incomes) {
            if ($student->guardians()->exists()) {
                return; // sudah ada, jaga idempoten
            }

            $account = $student->parents->first();
            $surname = \Illuminate\Support\Str::afterLast(trim($student->name), ' ');
            $seed = $student->id;

            $ayahIsAccount = $account && ! str_contains($account->name, 'Ibu');
            $ibuIsAccount = $account && str_contains($account->name, 'Ibu');

            Guardian::create([
                'student_id' => $student->id,
                'type' => 'ayah',
                'name' => $ayahIsAccount ? $account->name : 'Bapak ' . $surname,
                'nik' => '3171' . str_pad((string) (20000000000 + $seed * 91), 12, '0', STR_PAD_LEFT),
                'phone' => $ayahIsAccount ? $account->phone : '0813' . str_pad((string) (10000000 + $seed * 373), 8, '0', STR_PAD_LEFT),
                'occupation' => $occupations[$seed % count($occupations)],
                'income_range' => $incomes[$seed % count($incomes)],
                'user_id' => $ayahIsAccount ? $account->id : null,
            ]);

            Guardian::create([
                'student_id' => $student->id,
                'type' => 'ibu',
                'name' => $ibuIsAccount ? $account->name : 'Ibu ' . $surname,
                'nik' => '3171' . str_pad((string) (30000000000 + $seed * 91), 12, '0', STR_PAD_LEFT),
                'phone' => $ibuIsAccount ? $account->phone : '0852' . str_pad((string) (20000000 + $seed * 373), 8, '0', STR_PAD_LEFT),
                'occupation' => ($seed % 3 === 0) ? 'Ibu Rumah Tangga' : $occupations[($seed + 2) % count($occupations)],
                'income_range' => $incomes[($seed + 1) % count($incomes)],
                'user_id' => $ibuIsAccount ? $account->id : null,
            ]);
        });
    }
}
