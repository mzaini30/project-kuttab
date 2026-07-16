<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data orang tua / wali santri (Ayah, Ibu, Wali) — terpisah dari akun login
     * agar mudah dicari. Boleh ditautkan ke akun User (role=parent) via user_id.
     */
    public function up(): void
    {
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('type', ['ayah', 'ibu', 'wali'])->default('ayah');
            $table->string('name');
            $table->string('nik')->nullable();
            $table->string('phone')->nullable();
            $table->string('occupation')->nullable();          // Pekerjaan
            $table->string('income_range')->nullable();        // Rentang penghasilan
            // Tautan opsional ke akun login orang tua
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardians');
    }
};
