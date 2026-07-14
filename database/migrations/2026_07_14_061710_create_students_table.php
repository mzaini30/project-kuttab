<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data Siswa / Santri — entitas terpisah dari User (bukan akun login).
     * Terhubung ke kampus/rumah belajar dan ke orang tua (via pivot parent_student).
     */
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained('campuses')->cascadeOnDelete();
            $table->string('nis')->nullable()->unique();  // Nomor Induk Siswa
            $table->string('name');
            $table->string('nickname')->nullable();        // Nama panggilan
            $table->enum('gender', ['L', 'P'])->default('L'); // Laki-laki / Perempuan
            $table->date('birth_date')->nullable();
            // Kelas SD: 1 s/d 6
            $table->unsignedTinyInteger('grade_level')->default(1);
            $table->string('address')->nullable();
            $table->enum('status', ['active', 'inactive', 'graduated'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
