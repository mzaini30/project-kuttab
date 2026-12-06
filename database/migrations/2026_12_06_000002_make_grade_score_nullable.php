<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Izinkan kolom `score` pada `grades` bernilai null agar guru dapat mengisi
     * deskripsi capaian melalui modul Deskripsi Nilai sebelum nilai angka
     * diinput atau disalin dari Olah Nilai.
     */
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->unsignedTinyInteger('score')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->unsignedTinyInteger('score')->nullable(false)->change();
        });
    }
};
