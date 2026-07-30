<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tahfidz: pola "Target → Pencapaian" + status (Tercapai/Terlampaui),
     * label juziyah yang diuji (mis. "Juz 30"), dan penguji.
     * Per-surah (Form Juziyah) butuh nilai angka + urutan surah.
     */
    public function up(): void
    {
        Schema::table('tahfidz_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('tahfidz_reports', 'juziyah')) {
                $table->string('juziyah')->nullable()->after('total_juz'); // mis. "Juz 30"
            }
            if (! Schema::hasColumn('tahfidz_reports', 'target')) {
                $table->string('target')->nullable()->after('juziyah');
            }
            if (! Schema::hasColumn('tahfidz_reports', 'achievement')) {
                $table->string('achievement')->nullable()->after('target'); // Pencapaian
            }
            if (! Schema::hasColumn('tahfidz_reports', 'status')) {
                $table->string('status')->nullable()->after('achievement'); // tercapai | terlampaui | belum
            }
            if (! Schema::hasColumn('tahfidz_reports', 'quran_coordinator_id')) {
                $table->foreignId('quran_coordinator_id')->nullable()->after('created_by')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('tahfidz_reports', 'examiner_id')) {
                $table->foreignId('examiner_id')->nullable()->after('quran_coordinator_id')
                    ->constrained('users')->nullOnDelete(); // Guru Penguji
            }
        });

        Schema::table('tahfidz_details', function (Blueprint $table) {
            if (! Schema::hasColumn('tahfidz_details', 'score')) {
                $table->unsignedTinyInteger('score')->nullable()->after('to_ayah'); // 0-100
            }
            if (! Schema::hasColumn('tahfidz_details', 'sort_order')) {
                $table->unsignedSmallInteger('sort_order')->default(0)->after('murojaah_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tahfidz_reports', function (Blueprint $table) {
            foreach (['quran_coordinator_id', 'examiner_id'] as $fk) {
                if (Schema::hasColumn('tahfidz_reports', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            foreach (['juziyah', 'target', 'achievement', 'status'] as $column) {
                if (Schema::hasColumn('tahfidz_reports', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('tahfidz_details', function (Blueprint $table) {
            foreach (['score', 'sort_order'] as $column) {
                if (Schema::hasColumn('tahfidz_details', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
