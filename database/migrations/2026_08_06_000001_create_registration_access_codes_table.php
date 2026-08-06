<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode akses PPDB — dibuat admin, dikirim ke calon santri lewat WhatsApp
     * setelah pembayaran pendaftaran diterima. Kode inilah yang membuka
     * formulir pendaftaran santri baru.
     */
    public function up(): void
    {
        Schema::create('registration_access_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('calon_nama')->nullable();
            $table->string('calon_wa')->nullable();
            $table->text('note')->nullable();
            $table->enum('status', ['aktif', 'terpakai', 'nonaktif'])->default('aktif');
            $table->timestamp('used_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_access_codes');
    }
};
