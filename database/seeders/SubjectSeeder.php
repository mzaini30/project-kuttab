<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Mata pelajaran Kuttab Baitul Izzah, dikelompokkan sesuai rapot akademik
     * (Leger 1A Semester Genap 2025/2026). Kategori "Qur'an" tidak diisi di sini
     * karena tahfidz/tahsin ditangani rapot Qur'an terpisah.
     *
     * Urutan array = urutan tampil pada rapot; sort_order diisi otomatis.
     *
     * Idempoten: updateOrCreate by name, aman untuk fresh & DB inkremental.
     *
     * @var array<string, array<int, string>>
     */
    private const SUBJECTS_BY_CATEGORY = [
        'muatan_khusus' => [
            "Syu'abul Iman",
            'Adab',
            'Kisah',
        ],
        'tsaqofah' => [
            "Hadits dan Do'a",
            'Fiqih',
            'Fiqih Praktik',
            'Bahasa Arab/Kitabah',
        ],
        'murofaqot' => [
            'Bahasa Indonesia',
            'Matematika',
            'IPA/IPS',
            // Mapel Murofaqot pada rapot MID Semester.
            'Calis',
            'Berhitung',
            'Kreatifitas',
        ],
    ];

    public function run(): void
    {
        $sortOrder = 1;

        foreach (self::SUBJECTS_BY_CATEGORY as $category => $names) {
            foreach ($names as $name) {
                Subject::updateOrCreate(
                    ['name' => $name],
                    [
                        'category' => $category,
                        'sort_order' => $sortOrder++,
                    ],
                );
            }
        }

        // Bersihkan sisa mapel stub lama (tanpa kategori) yang tidak dipakai
        // relasi apa pun, agar tidak mengotori rapot berkategori.
        Subject::whereNull('category')
            ->whereDoesntHave('materials')
            ->whereDoesntHave('assignments')
            ->whereDoesntHave('schedules')
            ->delete();
    }
}
