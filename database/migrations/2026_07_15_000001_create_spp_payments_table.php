<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pembayaran SPP bulanan per siswa.
     */
    public function up(): void
    {
        Schema::create('spp_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            // Periode SPP
            $table->unsignedTinyInteger('period_month'); // 1-12
            $table->unsignedSmallInteger('period_year');
            $table->unsignedInteger('amount');            // Nominal (Rupiah)
            $table->enum('status', ['unpaid', 'paid', 'pending'])->default('unpaid');
            $table->date('paid_at')->nullable();
            $table->string('method')->nullable();         // tunai / transfer, dll
            $table->text('notes')->nullable();
            // Dicatat oleh admin/tutor (opsional)
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Satu tagihan SPP per siswa per bulan-tahun
            $table->unique(['student_id', 'period_month', 'period_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spp_payments');
    }
};
