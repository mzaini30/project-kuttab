<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perizinan Santri — surat izin sakit/keperluan yang diajukan wali dan
     * disetujui pihak kuttab.
     *
     * Izin yang disetujui ikut mengisi Daftar Hadir pada tanggal yang belum
     * ada catatan gurunya (lihat AttendanceRecap), supaya santri berizin tidak
     * terlanjur terhitung alpha di rapot.
     */
    public function up(): void
    {
        Schema::create('student_permits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            // Sengaja hanya sakit/izin — dua-duanya harus bisa dipetakan ke
            // kolom KET (S/I) pada daftar hadir. Alpha bukan sesuatu yang diajukan.
            $table->string('type')->default('izin');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason');
            // Surat dokter / surat keterangan orang tua.
            $table->string('attachment_path')->nullable();
            // diajukan / disetujui / ditolak
            $table->string('status')->default('diajukan');
            // Catatan pihak kuttab saat menyetujui atau menolak.
            $table->text('decision_note')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_permits');
    }
};
