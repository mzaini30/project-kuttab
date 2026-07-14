<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapot (header) — satu rapot per siswa per semester per tahun ajaran.
     * Detail nilai per mata pelajaran disimpan di tabel grades.
     */
    public function up(): void
    {
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');        // 1 (Ganjil) / 2 (Genap)
            $table->string('academic_year');                // mis. 2025/2026
            $table->text('homeroom_note')->nullable();      // Catatan wali kelas
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'semester', 'academic_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_cards');
    }
};
