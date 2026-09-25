<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai Tahsin & Tahfidz rapot MID Semester, diisi lewat menu
     * "Nilai MID Tahsin Tahfidz". Kuantitatif berupa teks bebas (mis.
     * "UMMI Jilid 1 Hal 20", "Al Qori'ah"); kualitatif salah satu dari
     * Terlampaui / Tercapai / Belum Tercapai.
     */
    public function up(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->string('tahsin_kuantitatif')->nullable()->after('homeroom_note');
            $table->string('tahsin_kualitatif', 20)->nullable()->after('tahsin_kuantitatif');
            $table->string('tahfidz_kuantitatif')->nullable()->after('tahsin_kualitatif');
            $table->string('tahfidz_kualitatif', 20)->nullable()->after('tahfidz_kuantitatif');
        });
    }

    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropColumn([
                'tahsin_kuantitatif',
                'tahsin_kualitatif',
                'tahfidz_kuantitatif',
                'tahfidz_kualitatif',
            ]);
        });
    }
};
