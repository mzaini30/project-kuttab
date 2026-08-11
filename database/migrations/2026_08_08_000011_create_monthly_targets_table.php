<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Target Bulanan halaqah Qur'an — satu baris per kelas per bulan.
     *
     * Capaian tiap santri terhadap target ini disimpan di
     * `monthly_target_students`, mengikuti pola lembar nilai
     * (score_sheets + score_sheet_students) yang sudah dipakai modul akademik.
     */
    public function up(): void
    {
        Schema::create('monthly_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_class_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');           // 1-12
            // Isi targetnya, mis. "An-Naba ayat 1-20" atau "Jilid 2 hal. 10-25".
            $table->text('target');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Satu target per kelas per bulan.
            $table->unique(['quran_class_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_targets');
    }
};
