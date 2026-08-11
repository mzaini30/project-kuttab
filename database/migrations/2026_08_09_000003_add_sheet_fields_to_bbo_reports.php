<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lembar BBO dicetak per santri, bukan per rombel: poin A.2 menyebut nama
     * ananda beserta target tahsin dan hafalannya sendiri. Sisi laporan orang
     * tua (bagian C) juga terbagi mengikuti empat pembiasaan di bagian A,
     * bukan satu catatan bebas.
     *
     * Kolom `parent_note` yang lama tetap dipertahankan sebagai catatan umum
     * supaya data yang mungkin sudah terisi tidak hilang.
     */
    public function up(): void
    {
        Schema::table('bbo_reports', function (Blueprint $table) {
            // Personalisasi poin A.2 pada cetakan.
            if (! Schema::hasColumn('bbo_reports', 'tahsin_target')) {
                $table->string('tahsin_target')->nullable()->after('student_id');
            }

            if (! Schema::hasColumn('bbo_reports', 'tahfidz_target')) {
                $table->string('tahfidz_target')->nullable()->after('tahsin_target');
            }

            // Bagian C — satu kolom per pembiasaan.
            foreach (['note_sholat', 'note_tahsin', 'note_adab', 'note_learning', 'suggestion'] as $column) {
                if (! Schema::hasColumn('bbo_reports', $column)) {
                    $table->text($column)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('bbo_reports', function (Blueprint $table) {
            $table->dropColumn([
                'tahsin_target',
                'tahfidz_target',
                'note_sholat',
                'note_tahsin',
                'note_adab',
                'note_learning',
                'suggestion',
            ]);
        });
    }
};
