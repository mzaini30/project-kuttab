<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapot Qur'an memakai pola "Target → Pencapaian" per aspek
     * (mis. Target: UMMI 3 Halaman 40, Pencapaian: UMMI 3 Hal 29).
     * Serta penandatangan: Koordinator Qur'an & Guru Al-Qur'an.
     */
    public function up(): void
    {
        Schema::table('tahsin_assessments', function (Blueprint $table) {
            if (! Schema::hasColumn('tahsin_assessments', 'target')) {
                $table->string('target')->nullable()->after('aspect');
            }
            if (! Schema::hasColumn('tahsin_assessments', 'achievement')) {
                $table->string('achievement')->nullable()->after('target'); // Pencapaian
            }
        });

        Schema::table('tahsin_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('tahsin_reports', 'quran_coordinator_id')) {
                $table->foreignId('quran_coordinator_id')->nullable()->after('created_by')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('tahsin_reports', 'quran_teacher_id')) {
                $table->foreignId('quran_teacher_id')->nullable()->after('quran_coordinator_id')
                    ->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tahsin_reports', function (Blueprint $table) {
            foreach (['quran_coordinator_id', 'quran_teacher_id'] as $fk) {
                if (Schema::hasColumn('tahsin_reports', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
        });

        Schema::table('tahsin_assessments', function (Blueprint $table) {
            foreach (['target', 'achievement'] as $column) {
                if (Schema::hasColumn('tahsin_assessments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
