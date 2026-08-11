<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kalender Pendidikan — sumber "Reminder Kalender Akademik" pada dashboard.
     *
     * Kolomnya mengikuti berkas "Template_Import_Kalender_Pendidikan…xlsx"
     * dari pengelola apa adanya, supaya berkas itu bisa diimpor tanpa
     * penyesuaian manual lebih dulu.
     */
    public function up(): void
    {
        Schema::create('academic_calendar_events', function (Blueprint $table) {
            $table->id();
            // KODE KEGIATAN, mis. AKD-001. Dipakai importer untuk mengenali
            // baris yang sama sehingga berkas boleh diimpor berulang.
            $table->string('code')->nullable();
            $table->string('academic_year');
            $table->string('name');
            // Kategori dibiarkan bebas: templatenya memakai Orientasi, Akademik,
            // Keagamaan, Kegiatan, Ujian, Rapat, Libur, Libur/Peringatan — dan
            // daftar itu bisa bertambah tanpa perlu migrasi lagi.
            $table->string('category')->default('Kegiatan');
            $table->text('description')->nullable();
            $table->string('person_in_charge')->nullable();
            $table->string('location')->nullable();
            $table->date('start_date');
            // Kegiatan sehari mengisi tanggal selesai sama dengan tanggal mulai.
            $table->date('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            // Kolom REMINDER_7_HARI / _3_HARI / _1_HARI pada template.
            $table->boolean('remind_7')->default(true);
            $table->boolean('remind_3')->default(true);
            $table->boolean('remind_1')->default(true);
            $table->string('wa_group')->nullable();
            // AKTIF / NONAKTIF
            $table->string('status')->default('aktif');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year', 'code']);
            $table->index(['status', 'start_date']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_calendar_events');
    }
};
