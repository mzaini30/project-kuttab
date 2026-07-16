<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapot Al-Qur'an Tahsin — penilaian aspek bacaan per semester.
     */
    public function up(): void
    {
        Schema::create('tahsin_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');            // 1 (Ganjil) / 2 (Genap)
            $table->string('academic_year');                    // mis. 2025/2026
            $table->string('level')->nullable();                // Jilid / tingkat tahsin
            $table->text('note')->nullable();                   // Catatan pembimbing
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'semester', 'academic_year'], 'tahsin_reports_unique');
        });

        Schema::create('tahsin_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahsin_report_id')->constrained('tahsin_reports')->cascadeOnDelete();
            $table->string('aspect');                           // Makhraj, Tajwid, Kelancaran, Adab
            $table->unsignedTinyInteger('score')->nullable();   // 0-100
            $table->string('predikat')->nullable();             // A/B/C atau Mumtaz/Jayyid, dll
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahsin_assessments');
        Schema::dropIfExists('tahsin_reports');
    }
};
