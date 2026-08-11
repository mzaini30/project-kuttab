<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rombel Kelas Qur'an — halaqah tahsin/tahfidz, dikelompokkan menurut
     * capaian Qur'an santri, bukan menurut jenjang kelas.
     *
     * Sengaja tidak menumpang tabel `rombels`. Rombel akademik dipakai leger,
     * peringkat, lembar nilai, dan `Student::currentRombel()` yang mengambil
     * rombel terbaru milik santri — kelas Qur'an yang ikut nimbrung di sana
     * bisa terbaca sebagai rombel akademik dan merusak rapot.
     */
    public function up(): void
    {
        Schema::create('quran_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained('campuses')->cascadeOnDelete();
            $table->string('academic_year');              // mis. 2026/2027
            // tahsin / tahfidz — menentukan bentuk target bulanannya.
            $table->string('stage')->default('tahsin');
            // Tingkat bebas sesuai kurikulum Qur'an, mis. "Jilid 2" atau "Juz 30".
            $table->string('level')->nullable();
            $table->string('name');                       // mis. "Halaqah Abu Bakar"
            // Guru Qur'an pengampu halaqah.
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('schedule_note')->nullable();  // mis. "Ahad-Kamis, 07.30-09.00"
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['campus_id', 'academic_year', 'name']);
            $table->index('stage');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quran_classes');
    }
};
