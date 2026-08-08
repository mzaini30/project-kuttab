<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penugasan wali asuh ke santri penerima — inti data "Santri Penerima" GOTAPS.
     * Satu wali asuh boleh menanggung banyak santri, dan satu santri boleh
     * ditanggung beberapa wali asuh (patungan).
     */
    public function up(): void
    {
        Schema::create('foster_sponsorships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('foster_guardian_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            // Nominal yang ditanggung untuk santri ini per siklus.
            $table->unsignedInteger('amount');
            // bulanan / semester / tahunan / insidental — insidental tidak masuk reminder otomatis.
            $table->string('cycle')->default('bulanan');
            // Tanggal jatuh tempo dalam siklus berjalan (1-28 agar aman di Februari).
            $table->unsignedTinyInteger('due_day')->default(10);
            $table->date('start_date');
            // Null = berjalan terus sampai dihentikan.
            $table->date('end_date')->nullable();
            // aktif / tertunda / selesai
            $table->string('status')->default('aktif');
            $table->text('notes')->nullable();
            // Jejak reminder WA, pola sama dengan bills.
            $table->timestamp('last_reminder_at')->nullable();
            $table->unsignedInteger('reminder_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'cycle']);
            $table->index('student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foster_sponsorships');
    }
};
