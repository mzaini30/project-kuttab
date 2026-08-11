<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            // umum / kegiatan / kajian / akademik / keuangan — lihat Announcement::categoryOptions().
            $table->string('category')->default('umum');
            // Sasaran pembaca: semua / guru / ortu. Menentukan panel mana yang menampilkan.
            $table->string('audience')->default('semua');
            // Kosong = berlaku untuk seluruh kampus.
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
            // Null = masih draf, belum tayang.
            $table->timestamp('published_at')->nullable();
            // Null = tayang terus sampai dicabut manual.
            $table->date('expires_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->string('attachment_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['published_at', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
