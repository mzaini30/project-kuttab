<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tagihan santri (generalisasi SPP + biaya sekali/agenda).
     * - Tagihan berulang (SPP): period_month & period_year terisi.
     * - Tagihan sekali/agenda: title terisi, period boleh null.
     */
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('fee_type_id')->constrained('fee_types')->cascadeOnDelete();
            $table->string('title')->nullable();                  // mis. "Study Tour Bandung"
            $table->unsignedTinyInteger('period_month')->nullable();  // 1-12 (SPP)
            $table->unsignedSmallInteger('period_year')->nullable();
            $table->unsignedInteger('amount');
            $table->enum('status', ['unpaid', 'pending', 'paid'])->default('unpaid');
            $table->date('due_date')->nullable();
            $table->date('paid_at')->nullable();
            $table->string('method')->nullable();                 // tunai / transfer
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Cegah duplikat tagihan berulang (SPP) per periode
            $table->unique(['student_id', 'fee_type_id', 'period_month', 'period_year'], 'bills_recurring_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
