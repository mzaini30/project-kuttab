<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buku Kasus — log kejadian per santri.
     *
     * Berbeda dari Klinik Adab: di sini kejadiannya dicatat apa adanya. Kasus
     * yang ternyata perlu pembinaan berkelanjutan ditautkan ke berkas Klinik
     * Adab lewat `adab_case_id`, jadi catatan kejadiannya tidak digandakan.
     */
    public function up(): void
    {
        Schema::create('case_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('occurred_on');
            // akademik / adab / kedisiplinan / kesehatan / lainnya
            $table->string('category')->default('lainnya');
            $table->string('title');
            $table->text('chronology');
            // Tindakan yang sudah diambil saat itu juga.
            $table->text('handling')->nullable();
            $table->text('follow_up')->nullable();
            // baru / ditangani / selesai
            $table->string('status')->default('baru');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            // Terisi bila kasus ini naik menjadi pembinaan di Klinik Adab.
            $table->foreignId('adab_case_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index('occurred_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_books');
    }
};
