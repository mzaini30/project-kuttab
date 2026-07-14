<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kampus / Rumah Belajar tempat kegiatan homeschooling berlangsung.
     */
    public function up(): void
    {
        Schema::create('campuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');            // Nama rumah belajar / kampus
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('head_name')->nullable(); // Penanggung jawab / kepala
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campuses');
    }
};
