<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Baris nilai per santri pada satu lembar Olah Nilai.
     *
     * Struktur kolom mengikuti sheet Excel:
     * - Sikap    : tiap pertemuan dinilai 3 aspek (D/T/A), plus ujian MID & Semester (D/T/J).
     * - Akademik : Nilai Tugas Harian (NTH) & Nilai Ulangan Harian (NUH) berupa daftar,
     *              plus Nilai MID dan Nilai Semester.
     */
    public function up(): void
    {
        Schema::create('score_sheet_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('score_sheet_id')->constrained('score_sheets')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();

            // Sikap — daftar pertemuan [{d,t,a}, ...] dan ujian {d,t,j}.
            $table->json('attitude_meetings')->nullable();
            $table->json('attitude_mid')->nullable();
            $table->json('attitude_semester')->nullable();

            // Akademik — daftar [{score}, ...].
            $table->json('assignments')->nullable();   // NTH
            $table->json('quizzes')->nullable();       // NUH
            $table->decimal('mid_score', 5, 2)->nullable();
            $table->decimal('semester_score', 5, 2)->nullable();

            // Nilai akhir akademik hasil perbaikan (menimpa hasil hitung bila diisi).
            $table->decimal('academic_override', 5, 2)->nullable();

            // Deskripsi capaian yang akan disalin ke rapot.
            $table->text('description')->nullable();

            $table->timestamps();

            $table->unique(['score_sheet_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('score_sheet_students');
    }
};
