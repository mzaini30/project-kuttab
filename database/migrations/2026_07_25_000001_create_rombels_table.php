<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rombongan Belajar (Rombel) — satu kelas paralel pada satu kampus &
     * tahun ajaran. Contoh: "Awwal Alif 1A" di Kampus Kahoi TA 2026/2027.
     *
     * Rombel menjadi acuan untuk wali kelas, leger, dan perhitungan peringkat.
     */
    public function up(): void
    {
        Schema::create('rombels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained('campuses')->cascadeOnDelete();
            $table->string('academic_year');                 // mis. 2026/2027
            $table->string('level');                         // Tamhidi, Awwal, Tsaani, ...
            $table->string('paralel')->nullable();           // Alif, Ba', Ta'
            $table->string('code')->nullable();              // mis. 1A, 2B, 2C
            $table->string('name')->nullable();              // "Awwal Alif 1A" (diisi otomatis)
            $table->foreignId('homeroom_teacher_id')->nullable()   // Wali kelas
                ->constrained('users')->nullOnDelete();
            $table->foreignId('assistant_teacher_id')->nullable()  // Pendamping
                ->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Kode unik dalam satu kampus & tahun ajaran.
            $table->unique(['campus_id', 'academic_year', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rombels');
    }
};
