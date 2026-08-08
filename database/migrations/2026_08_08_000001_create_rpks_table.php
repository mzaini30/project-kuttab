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
        Schema::create('rpks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rombel_id')->constrained()->cascadeOnDelete();
            // Guru mapel penyusun RPK ini.
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            // 1 = Ganjil, 2 = Genap (sama seperti konvensi pada score_sheets/report_cards).
            $table->tinyInteger('semester');
            $table->string('topic');
            $table->string('subtopic')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            // Tiga kolom pembahasan khas RPK Kuttab.
            $table->text('iman')->nullable();
            $table->text('quran_hadits')->nullable();
            $table->text('ilmu')->nullable();
            // Tiga tahap kegiatan pembelajaran.
            $table->text('activity_opening')->nullable();
            $table->text('activity_core')->nullable();
            $table->text('activity_closing')->nullable();
            // Berkas RPK asli (docx/pdf), opsional bila guru sudah mengisi kolom di atas.
            $table->string('file_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rpks');
    }
};
