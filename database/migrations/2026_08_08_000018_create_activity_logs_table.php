<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log Aktivitas — jejak siapa membuat, mengubah, atau menghapus data
     * penting, untuk ditelusuri saat ada selisih data.
     *
     * Sengaja ditulis sendiri, bukan menambah dependensi, karena yang
     * dibutuhkan hanya pencatatan sederhana pada segelintir model.
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            // Null bila perubahan berasal dari perintah terjadwal/seeder.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // created / updated / deleted
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            // Label saat kejadian dicatat, disimpan apa adanya supaya jejak
            // tetap terbaca walau datanya kemudian dihapus.
            $table->string('subject_label')->nullable();
            // Kolom yang berubah: [kolom => [sebelum, sesudah]].
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
