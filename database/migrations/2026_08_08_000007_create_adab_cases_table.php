<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Klinik Adab — santri yang sedang dibina adabnya, bukan sekadar catatan
     * kejadian. Satu baris hidup dari temuan sampai dinyatakan tuntas, dengan
     * riwayat sesinya tersimpan di `adab_sessions`.
     */
    public function up(): void
    {
        Schema::create('adab_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            // adab_makan / adab_bicara / ... — lihat AdabCase::categoryOptions().
            $table->string('category')->default('lainnya');
            // Temuan yang melatarbelakangi pembinaan.
            $table->text('finding');
            // Rencana pembinaan yang disepakati pembina.
            $table->text('plan')->nullable();
            // Ustadz/ustadzah yang membina.
            $table->foreignId('coach_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            // dalam_pembinaan / dipantau / tuntas
            $table->string('status')->default('dalam_pembinaan');
            $table->date('started_on');
            $table->date('resolved_on')->nullable();
            // Kesimpulan saat pembinaan ditutup.
            $table->text('outcome')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index('started_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adab_cases');
    }
};
