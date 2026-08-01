<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ketidakhadiran santri pada satu pertemuan.
     *
     * Sengaja hanya menyimpan santri yang TIDAK hadir — persis kolom "Nama
     * santri yang tidak hadir" pada jurnal aslinya. Santri tanpa baris di sini
     * dianggap hadir, sepanjang pertemuannya sudah ditandai
     * `journal_entries.attendance_recorded_at`.
     *
     * Efek sampingnya menguntungkan: kiriman dari ponsel tetap kecil, cocok
     * dengan antrian luring yang menyimpan formulir di perangkat.
     */
    public function up(): void
    {
        Schema::create('journal_absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['sakit', 'izin', 'alpha'])->default('alpha');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['journal_entry_id', 'student_id']);
            $table->index('student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_absences');
    }
};
