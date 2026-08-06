<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data yang diisi calon santri lewat formulir PPDB publik. Menunggu
     * ditinjau admin sebelum resmi menjadi data Santri (tabel students).
     */
    public function up(): void
    {
        Schema::create('student_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_access_code_id')->nullable()
                ->constrained('registration_access_codes')->nullOnDelete();

            // Data calon santri
            $table->string('name');
            $table->string('nickname')->nullable();
            $table->enum('gender', ['L', 'P']);
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('nik')->nullable();
            $table->string('address')->nullable();
            $table->string('previous_school')->nullable();
            $table->string('registration_class')->nullable();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();

            // Data orang tua / wali
            $table->string('father_name')->nullable();
            $table->string('father_phone')->nullable();
            $table->string('father_occupation')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_phone')->nullable();
            $table->string('mother_occupation')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone')->nullable();

            $table->text('notes')->nullable();

            // Peninjauan admin
            $table->enum('status', ['menunggu', 'diterima', 'ditolak'])->default('menunggu');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_registrations');
    }
};
