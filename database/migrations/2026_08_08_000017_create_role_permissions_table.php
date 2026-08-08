<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menu panel admin yang boleh dibuka sebuah peran.
     *
     * Hanya izin yang DIBERIKAN yang disimpan; tidak adanya baris berarti
     * tidak boleh. `permission` diisi slug resource/halaman Filament
     * (mis. "bills", "foster-guardians"), sehingga daftarnya ikut bertambah
     * sendiri saat ada menu baru tanpa perlu migrasi lagi.
     *
     * Super admin tidak pernah membaca tabel ini — aksesnya selalu penuh,
     * supaya pengelola mustahil mengunci dirinya sendiri dari sistem.
     */
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->string('permission');
            $table->timestamps();

            $table->unique(['role_id', 'permission']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
