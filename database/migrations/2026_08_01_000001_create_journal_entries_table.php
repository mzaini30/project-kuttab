<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jurnal Pembelajaran Guru Mapel — padanan digital berkas
     * "Jurnal Pembelajaran Guru Mapel.docx" yang diisi guru tiap pertemuan.
     *
     * Satu baris = satu pertemuan pada satu lembar Olah Nilai Mapel. Identitas
     * kop jurnal (guru, mapel, kuttab, semester, tahun ajaran) sudah dipegang
     * `score_sheets`, jadi tidak diulang di sini.
     */
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('score_sheet_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('meeting_no');              // Pertemuan ke-
            $table->date('held_on')->nullable();                    // Hari / Tanggal
            $table->text('topic')->nullable();                      // Judul / Poin Penting Materi
            $table->json('assessment_types')->nullable();           // Jenis penilaian yang dilakukan
            $table->unsignedTinyInteger('attitude_index')->nullable(); // Tautan opsional ke kolom sikap

            // Penanda presensi sudah diisi. Tanpa ini, "semua santri hadir"
            // tidak bisa dibedakan dari "presensi belum disentuh" — sebab yang
            // disimpan di journal_absences hanya santri yang TIDAK hadir.
            $table->timestamp('attendance_recorded_at')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['score_sheet_id', 'meeting_no']);
            $table->index('held_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
