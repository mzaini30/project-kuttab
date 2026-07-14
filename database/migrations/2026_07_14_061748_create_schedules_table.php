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
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            // Tutor pengampu jadwal (relasi ke tabel users)
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            // Kampus / rumah belajar tempat jadwal berlangsung (opsional untuk online)
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->string('title')->nullable();
            // Tipe pertemuan: online atau offline (tatap muka)
            $table->enum('type', ['online', 'offline'])->default('online');
            // Waktu pelaksanaan jadwal
            $table->dateTime('start_time');
            $table->dateTime('end_time')->nullable();
            // Link meeting (Zoom/Meet) untuk jadwal online
            $table->string('link')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
