<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Selaraskan skema `facilities` untuk database yang MIGRASINYA INKREMENTAL
     * (mis. produksi), di mana kolom lama `category` (string) belum diganti
     * menjadi FK `facility_category_id`.
     *
     * Idempoten & aman untuk fresh migrate (kolom FK sudah dibuat di migrasi
     * create_facilities_table → cabang penambahan dilewati).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('facilities', 'facility_category_id')) {
            Schema::table('facilities', function (Blueprint $table) {
                $table->foreignId('facility_category_id')->nullable()->after('campus_id')
                    ->constrained('facility_categories')->nullOnDelete();
            });
        }

        // Buang kolom string lama bila masih ada.
        if (Schema::hasColumn('facilities', 'category')) {
            Schema::table('facilities', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }

    public function down(): void
    {
        // Tidak dibalik: kolom `category` string tidak dikembalikan.
    }
};
