<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Simpan penguji juziyah per nomor juz (JSON map: {"30": user_id, "2": user_id})
     * agar tiap santri pada setiap juz bisa memakai penguji yang berbeda dari
     * Guru Qur'an bawaannya tanpa mengubah pengelompokan halaqah/rapot utama.
     */
    public function up(): void
    {
        Schema::table('tahfidz_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('tahfidz_reports', 'juziyah_examiners')) {
                $table->json('juziyah_examiners')->nullable()->after('examiner_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tahfidz_reports', function (Blueprint $table) {
            if (Schema::hasColumn('tahfidz_reports', 'juziyah_examiners')) {
                $table->dropColumn('juziyah_examiners');
            }
        });
    }
};
