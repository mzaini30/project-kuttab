<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Capaian tiap santri terhadap target bulanan halaqahnya.
     */
    public function up(): void
    {
        Schema::create('monthly_target_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            // Yang benar-benar dicapai santri, mis. "An-Naba ayat 1-15".
            $table->text('achievement')->nullable();
            // belum / tercapai / terlampaui — kosakata sama dengan TahfidzReport::STATUSES.
            $table->string('status')->default('belum');
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['monthly_target_id', 'student_id']);
            $table->index('student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_target_students');
    }
};
