<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `users.role` semula enum dengan empat nilai tetap. Sejak peran menjadi
     * data (lihat tabel `roles`), enum itu justru menolak peran tambahan
     * seperti Bendahara — CHECK constraint-nya menggagalkan penyimpanan.
     *
     * Nilainya tidak berubah sama sekali, hanya tipe kolomnya yang dilonggarkan
     * menjadi string. Daftar peran yang sah kini dijaga tabel `roles` dan
     * pilihan pada formulir pengguna.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('student')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['super_admin', 'tutor', 'parent', 'student'])
                ->default('student')
                ->change();
        });
    }
};
