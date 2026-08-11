<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Realisasi dana masuk dari wali asuh — sumber angka "Laporan Pembiayaan".
     */
    public function up(): void
    {
        Schema::create('foster_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('foster_sponsorship_id')->constrained()->cascadeOnDelete();
            // Kunci periode siklus: "2026-08" (bulanan), "2026-S1" (semester), "2026" (tahunan).
            // Dipakai reminder untuk tahu periode berjalan sudah tertutup atau belum.
            $table->string('period');
            $table->unsignedInteger('amount');
            $table->date('paid_at');
            // transfer / tunai / lainnya
            $table->string('method')->default('transfer');
            // Nomor referensi / berita acara transfer.
            $table->string('reference')->nullable();
            $table->string('proof_path')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['foster_sponsorship_id', 'period']);
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foster_contributions');
    }
};
