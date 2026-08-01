<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu baris hari kerja pada Jurnal Kehadiran Asatidzah.
     *
     * Kolom kegiatan (mapel, kelas Qur'an, digantikan/menggantikan, piket,
     * rapat) disimpan sebagai JSON berisi tanda centang — bentuknya memang
     * daftar tanda, bukan besaran, dan daftarnya masih mungkin berubah tanpa
     * perlu migrasi baru.
     *
     * Baris rekap pada berkas aslinya SENGAJA tidak disimpan: seluruhnya
     * pencacahan dari baris harian, dan menyimpannya hanya mengundang selisih
     * antara angka rekap dan isian sebenarnya.
     */
    public function up(): void
    {
        Schema::create('teacher_attendance_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_attendance_period_id')
                ->constrained('teacher_attendance_periods')
                ->cascadeOnDelete();
            $table->date('worked_on');
            $table->time('arrived_at')->nullable();   // WAKTU — TIBA
            $table->time('left_at')->nullable();      // WAKTU — PULANG

            // Kehadiran dan keterlambatan dipisah: pada berkas aslinya
            // "IZIN/SAKIT" dan "TERLAMBAT" adalah dua baris rekap berbeda,
            // dan guru yang terlambat tetap terhitung hadir.
            $table->enum('status', ['hadir', 'sakit', 'izin', 'cuti'])->default('hadir');
            $table->boolean('is_late')->default(false);

            $table->json('activities')->nullable();
            $table->text('notes')->nullable();        // KETERANGAN
            $table->timestamps();

            $table->unique(['teacher_attendance_period_id', 'worked_on'], 'teacher_attendance_days_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_attendance_days');
    }
};
