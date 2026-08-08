<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat sesi pembinaan pada satu kasus Klinik Adab.
     */
    public function up(): void
    {
        Schema::create('adab_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adab_case_id')->constrained()->cascadeOnDelete();
            $table->date('held_on');
            // Materi / fokus sesi.
            $table->string('topic');
            $table->text('notes')->nullable();
            // membaik / tetap / menurun — perkembangan yang teramati di sesi ini.
            $table->string('progress')->nullable();
            $table->foreignId('conducted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['adab_case_id', 'held_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adab_sessions');
    }
};
