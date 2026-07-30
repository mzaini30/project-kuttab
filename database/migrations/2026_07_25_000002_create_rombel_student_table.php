<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot: santri yang tergabung dalam sebuah rombel.
     * Karena rombel sudah membawa tahun ajaran, satu santri bisa muncul di
     * beberapa rombel lintas tahun (riwayat kenaikan) namun satu per tahun.
     *
     * `roll_number` = nomor urut / absen santri dalam rombel (kolom "NOMOR"
     * pada leger & rapot).
     */
    public function up(): void
    {
        Schema::create('rombel_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rombel_id')->constrained('rombels')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedSmallInteger('roll_number')->nullable();
            $table->timestamps();

            $table->unique(['rombel_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rombel_student');
    }
};
