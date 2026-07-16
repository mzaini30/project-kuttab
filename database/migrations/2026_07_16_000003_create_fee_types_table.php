<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jenis biaya (SPP Bulanan, Uang Pendaftaran, Seragam, Kegiatan/Study Tour, dll).
     */
    public function up(): void
    {
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('default_amount')->nullable(); // Nominal default (Rupiah)
            $table->boolean('is_recurring')->default(false);       // true = tagihan bulanan (SPP)
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_types');
    }
};
