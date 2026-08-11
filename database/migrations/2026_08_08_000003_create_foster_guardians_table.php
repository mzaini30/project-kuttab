<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wali asuh program GOTAPS — donatur yang membiayai santri.
     * Terpisah dari tabel `guardians` (orang tua/wali kandung santri).
     */
    public function up(): void
    {
        Schema::create('foster_guardians', function (Blueprint $table) {
            $table->id();
            // Kode wali asuh, mis. WA-0001. Diisi manual atau otomatis saat create.
            $table->string('code')->nullable()->unique();
            $table->string('name');
            // individu / lembaga / perusahaan
            $table->string('type')->default('individu');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('city')->nullable();
            $table->text('address')->nullable();
            // Nominal komitmen per siklus (rupiah penuh, tanpa desimal — sama seperti bills.amount).
            $table->unsignedInteger('pledge_amount')->nullable();
            // bulanan / semester / tahunan / insidental
            $table->string('pledge_cycle')->default('bulanan');
            // aktif / nonaktif
            $table->string('status')->default('aktif');
            // Wali asuh yang tidak ingin namanya disebut di laporan publik.
            $table->boolean('is_anonymous')->default(false);
            $table->date('joined_at')->nullable();
            $table->text('notes')->nullable();
            // Akun login wali asuh (opsional, bila kelak diberi akses portal).
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foster_guardians');
    }
};
