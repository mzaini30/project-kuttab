<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BBO (Belajar Bersama Orang Tua) — kegiatan yang ditugaskan guru untuk
     * dikerjakan santri di rumah bersama orang tuanya.
     *
     * Satu baris = satu penugasan untuk satu rombel pada satu periode.
     * Laporan pelaksanaannya per santri ada di `bbo_reports`.
     */
    public function up(): void
    {
        Schema::create('bbo_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rombel_id')->constrained()->cascadeOnDelete();
            // Mapel terkait, bila kegiatannya menempel pada satu pelajaran.
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('material')->nullable();       // Materi yang dipelajari
            $table->text('instruction');                // Yang harus dikerjakan bersama ortu
            $table->date('assigned_on');
            $table->date('due_on')->nullable();
            $table->string('attachment_path')->nullable();
            $table->foreignId('tutor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['rombel_id', 'assigned_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bbo_activities');
    }
};
