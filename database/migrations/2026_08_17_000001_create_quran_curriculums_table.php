<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kurikulum baku Tahsin & Tahfidz Kuttab — silabus per jenjang per bulan
     * tahun ajaran (Juli–Juni), sumber dari berkas
     * "Kurikulum_Tahsin_Tahfidz_Kuttab_OK.xlsx".
     *
     * Terpisah dari `monthly_targets`: tabel ini rujukan baku lintas kampus/
     * tahun ajaran, sedangkan `monthly_targets` target operasional per halaqah.
     */
    public function up(): void
    {
        Schema::create('quran_curriculums', function (Blueprint $table) {
            $table->id();
            $table->string('grade');              // Tamhidi, Awwal, Tsaani, dst.
            $table->unsignedTinyInteger('grade_order');
            $table->string('month');               // Juli, Agustus, dst.
            $table->unsignedTinyInteger('month_order'); // 1=Juli … 12=Juni
            $table->text('tahsin')->nullable();
            $table->text('tahfidz')->nullable();
            $table->timestamps();

            $table->unique(['grade_order', 'month_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quran_curriculums');
    }
};
