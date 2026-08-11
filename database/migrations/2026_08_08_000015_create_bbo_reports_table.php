<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Laporan orang tua atas pelaksanaan satu kegiatan BBO di rumah.
     */
    public function up(): void
    {
        Schema::create('bbo_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bbo_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            // belum / sudah / tidak_bisa
            $table->string('status')->default('belum');
            $table->date('done_on')->nullable();
            // Catatan orang tua tentang jalannya kegiatan di rumah.
            $table->text('parent_note')->nullable();
            $table->string('proof_path')->nullable();
            // Tanggapan guru atas laporan tersebut.
            $table->text('tutor_note')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['bbo_activity_id', 'student_id']);
            $table->index('student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bbo_reports');
    }
};
