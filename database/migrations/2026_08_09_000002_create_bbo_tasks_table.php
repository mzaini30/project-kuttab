<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom "Catatan Ustadz Ustadzah" pada lembar BBO — satu baris di sini
     * menjadi satu kolom tabel pada cetakan.
     *
     * Nama mapelnya disimpan sebagai teks, bukan relasi ke `subjects`, karena
     * pada lembar aslinya judul kolom tidak selalu sama dengan mata pelajaran
     * resmi (mis. kolom "Adab", "Hadits dan Doa"). `subject_id` tetap
     * disediakan sebagai penanda opsional bila memang menunjuk mapel terdaftar.
     */
    public function up(): void
    {
        Schema::create('bbo_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bbo_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            // Judul kolom pada cetakan, mis. "Bahasa Indonesia".
            $table->string('heading');
            // Daftar tugas; ditulis bernomor dan dicetak apa adanya.
            $table->text('tasks');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['bbo_activity_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bbo_tasks');
    }
};
