<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\Facility;
use App\Models\FacilityCategory;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    /**
     * Sarpras (inventaris) per kampus. Butuh CampusSeeder & FacilityCategorySeeder.
     */
    public function run(): void
    {
        $categories = FacilityCategory::pluck('id', 'name');
        $jakarta = Campus::where('name', 'Rumah Belajar Cendekia')->first();
        $bandung = Campus::where('name', 'Rumah Belajar Nusantara')->first();

        if (! $jakarta || ! $bandung) {
            return;
        }

        $facilities = [
            [$jakarta, 'Meja Belajar', 'Furniture', 10, 'good'],
            [$jakarta, 'Kursi', 'Furniture', 20, 'good'],
            [$jakarta, 'Whiteboard', 'Alat Tulis', 2, 'good'],
            [$jakarta, 'Proyektor', 'Elektronik', 1, 'minor_damage'],
            [$jakarta, 'Kotak P3K', 'Kesehatan', 2, 'good'],
            [$bandung, 'Meja Belajar', 'Furniture', 8, 'good'],
            [$bandung, 'Rak Buku', 'Buku & Media', 3, 'good'],
            [$bandung, 'Laptop', 'Elektronik', 2, 'broken'],
            [$bandung, 'Bola', 'Olahraga', 5, 'good'],
        ];

        foreach ($facilities as [$campus, $name, $category, $qty, $condition]) {
            Facility::firstOrCreate(
                ['campus_id' => $campus->id, 'name' => $name],
                [
                    'facility_category_id' => $categories[$category] ?? null,
                    'quantity' => $qty,
                    'condition' => $condition,
                    'acquired_date' => now()->subMonths(6),
                ],
            );
        }
    }
}
