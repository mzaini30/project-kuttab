<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sejak tugas dipecah per mapel ke tabel `bbo_tasks` (mengikuti kolom
     * "Catatan Ustadz Ustadzah" pada lembar aslinya), kolom `instruction`
     * tidak lagi diisi. Statusnya dilonggarkan menjadi nullable agar lembar
     * baru bisa disimpan, dan kolomnya sengaja tidak dibuang supaya isi lama
     * — bila ada — tetap terbaca.
     */
    public function up(): void
    {
        Schema::table('bbo_activities', function (Blueprint $table) {
            $table->text('instruction')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('bbo_activities', function (Blueprint $table) {
            $table->text('instruction')->nullable(false)->change();
        });
    }
};
