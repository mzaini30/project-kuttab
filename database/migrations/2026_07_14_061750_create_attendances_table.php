<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            // Siswa/santri yang hadir (relasi ke tabel students)
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            // Pengisi presensi: orang tua atau tutor (relasi ke users)
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            // Status kehadiran
            $table->enum('status', ['present', 'absent', 'sick', 'permit'])->default('present');
            $table->text('notes')->nullable();
            // Foto/lampiran bukti portofolio kegiatan belajar
            $table->string('attachment')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
