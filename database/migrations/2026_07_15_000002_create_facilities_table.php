<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sarana & Prasarana (Sarpras) — inventaris per kampus/rumah belajar.
     */
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained('campuses')->cascadeOnDelete();
            $table->foreignId('facility_category_id')->nullable()  // Elektronik, Furniture, dll
                ->constrained('facility_categories')->nullOnDelete();
            $table->string('name');                       // Nama barang / fasilitas
            $table->unsignedInteger('quantity')->default(1);
            // Kondisi barang
            $table->enum('condition', ['good', 'minor_damage', 'broken'])->default('good');
            $table->date('acquired_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};
