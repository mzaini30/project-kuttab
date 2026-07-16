<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapot Tahfidz — capaian hafalan Al-Qur'an per semester.
     */
    public function up(): void
    {
        Schema::create('tahfidz_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');            // 1 (Ganjil) / 2 (Genap)
            $table->string('academic_year');
            $table->decimal('total_juz', 4, 2)->nullable();     // Total capaian juz, mis. 2.50
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'semester', 'academic_year'], 'tahfidz_reports_unique');
        });

        Schema::create('tahfidz_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahfidz_report_id')->constrained('tahfidz_reports')->cascadeOnDelete();
            $table->string('surah');                            // Nama surah
            $table->unsignedTinyInteger('juz')->nullable();     // Juz ke-
            $table->unsignedSmallInteger('from_ayah')->nullable();
            $table->unsignedSmallInteger('to_ayah')->nullable();
            $table->string('predikat')->nullable();             // Mumtaz / Jayyid Jiddan / Jayyid
            $table->enum('murojaah_status', ['lancar', 'cukup', 'kurang'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahfidz_details');
        Schema::dropIfExists('tahfidz_reports');
    }
};
