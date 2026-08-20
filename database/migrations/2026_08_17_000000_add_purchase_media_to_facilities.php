<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_price')->nullable()->after('acquired_date');
            $table->text('special_notes')->nullable()->after('notes');
            $table->string('photo_path')->nullable()->after('special_notes');
            $table->string('video_path')->nullable()->after('photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->dropColumn(['purchase_price', 'special_notes', 'photo_path', 'video_path']);
        });
    }
};
