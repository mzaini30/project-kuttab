<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot: santri yang tergabung dalam satu halaqah Qur'an.
     *
     * Satu santri boleh berpindah halaqah antar tahun ajaran, sebab tahun
     * ajarannya sudah melekat pada kelasnya.
     */
    public function up(): void
    {
        Schema::create('quran_class_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('roll_number')->nullable();
            $table->timestamps();

            $table->unique(['quran_class_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quran_class_student');
    }
};
