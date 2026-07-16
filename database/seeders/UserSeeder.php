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
        $users = [
            ['Super Admin', 'admin@homeschooling.test', 'super_admin', '081200000001'],
            ['Ustadz Budi', 'budi.tutor@homeschooling.test', 'tutor', '081200000011'],
            ['Ustadzah Sari', 'sari.tutor@homeschooling.test', 'tutor', '081200000012'],
            ['Ustadz Rahman', 'rahman.tutor@homeschooling.test', 'tutor', '081200000013'],
            ['Bapak Andi', 'andi.parent@homeschooling.test', 'parent', '081200000021'],
            ['Ibu Rina', 'rina.parent@homeschooling.test', 'parent', '081200000022'],
            ['Bapak Hasan', 'hasan.parent@homeschooling.test', 'parent', '081200000023'],
        ];

        foreach ($users as [$name, $email, $role, $phone]) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => $role,
                    'phone' => $phone,
                ],
            );
        }
    }
}
