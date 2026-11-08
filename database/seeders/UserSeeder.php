<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Akun yang bisa login: Super Admin, Tutor, dan beberapa Orang Tua.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Akun contoh tidak boleh dibuat di produksi.');
        }

        // [nama, email, role, telepon, NIP/NITP]
        $users = [
            ['Super Admin', 'admin@homeschooling.test', 'super_admin', '081200000001', '201001 1 001'],
            ['Ustadz Budi', 'budi.tutor@homeschooling.test', 'tutor', '081200000011', '201205 1 011'],
            ['Ustadzah Sari', 'sari.tutor@homeschooling.test', 'tutor', '081200000012', '201507 2 004'],
            ['Ustadz Rahman', 'rahman.tutor@homeschooling.test', 'tutor', '081200000013', '201607 1 014'],
            ['Bapak Andi', 'andi.parent@homeschooling.test', 'parent', '081200000021', null],
            ['Ibu Rina', 'rina.parent@homeschooling.test', 'parent', '081200000022', null],
            ['Bapak Hasan', 'hasan.parent@homeschooling.test', 'parent', '081200000023', null],
        ];

        foreach ($users as [$name, $email, $role, $phone, $nip]) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => $role,
                    'phone' => $phone,
                    'nip' => $nip,
                ],
            );
        }
    }
}
