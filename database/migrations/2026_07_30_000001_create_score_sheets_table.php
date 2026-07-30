<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lembar "Olah Nilai Mapel" — padanan digital dari berkas Excel
     * "Olah Nilai Mapel <MAPEL>.xlsx" yang dipakai guru tiap semester.
     *
     * Satu lembar = satu mata pelajaran, satu rombel, satu semester.
     * Bobot disimpan per lembar agar bisa disesuaikan tanpa mengubah kode.
     */
    public function up(): void
    {
        Schema::create('score_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rombel_id')->nullable()->constrained('rombels')->nullOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('tutor_id')->nullable()          // Pengampu
                ->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('semester')->default(1);   // 1 Ganjil, 2 Genap
            $table->string('academic_year');                       // mis. 2025/2026

            // Bobot nilai akademik (persen) — default mengikuti berkas Excel.
            $table->unsignedTinyInteger('weight_assignment')->default(30);  // NTH
            $table->unsignedTinyInteger('weight_quiz')->default(20);        // NUH
            $table->unsignedTinyInteger('weight_mid')->default(20);         // MID
            $table->unsignedTinyInteger('weight_semester')->default(30);    // Semester

            // Bobot nilai rapot = sikap vs akademik.
            $table->unsignedTinyInteger('weight_attitude')->default(55);
            $table->unsignedTinyInteger('weight_academic')->default(45);

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Satu mapel hanya punya satu lembar per rombel & periode.
            $table->unique(['rombel_id', 'subject_id', 'semester', 'academic_year'], 'score_sheets_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('score_sheets');
    }
};
