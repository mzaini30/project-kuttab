<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu periode Jurnal Kehadiran Asatidzah — padanan berkas
     * "Jurnal Kehadiran Asatidzah.xlsx", satu lembar per guru per periode.
     *
     * Periodenya berjalan tanggal 26 s.d. 25 bulan berikutnya, bukan bulan
     * kalender. Batasnya disimpan tegas sebagai tanggal, bukan diturunkan dari
     * bulan/tahun, supaya siklus yang tidak lazim ini tidak perlu ditebak
     * ulang di setiap pemakaian.
     */
    public function up(): void
    {
        Schema::create('teacher_attendance_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');   // mis. 2026-07-26
            $table->date('period_end');     // mis. 2026-08-25
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'period_start']);
            $table->index('period_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_attendance_periods');
    }
};
