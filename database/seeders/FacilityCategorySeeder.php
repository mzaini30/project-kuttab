<?php

namespace Database\Seeders;

use App\Models\FacilityCategory;
use Illuminate\Database\Seeder;

class FacilityCategorySeeder extends Seeder
{
    /**
     * Kategori barang Sarpras (Sarana & Prasarana).
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Furniture', 'description' => 'Meja, kursi, lemari, rak, dan perabot lainnya.'],
            ['name' => 'Elektronik', 'description' => 'Proyektor, laptop, komputer, printer, sound system.'],
            ['name' => 'Alat Tulis', 'description' => 'Whiteboard, spidol, penghapus, alat peraga.'],
            ['name' => 'Buku & Media', 'description' => 'Buku pelajaran, buku bacaan, poster edukasi.'],
            ['name' => 'Olahraga', 'description' => 'Bola, matras, dan perlengkapan olahraga.'],
            ['name' => 'Kesehatan', 'description' => 'Kotak P3K, obat-obatan, timbangan.'],
            ['name' => 'Kebersihan', 'description' => 'Sapu, pel, tempat sampah, alat kebersihan.'],
            ['name' => 'Dapur & Konsumsi', 'description' => 'Dispenser, peralatan makan, perlengkapan dapur.'],
        ];

        foreach ($categories as $category) {
            FacilityCategory::firstOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description']],
            );
        }
    }
}
