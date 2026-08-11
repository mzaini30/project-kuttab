<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyesuaikan Target Bulanan dengan berkas "Laporan Capaian Kelas Qur'an"
     * dari pengelola.
     *
     * Tiga hal yang berbeda dari rancangan semula:
     *
     *  1. Targetnya per santri, bukan satu untuk sekelas — pada berkas aslinya
     *     seorang santri bertarget "Ummi 6" sementara temannya "Ghorib".
     *  2. Ada dua jalur, Tahsin dan Tahfidz, masing-masing dengan target,
     *     capaian, dan keterangannya sendiri.
     *  3. Satu halaqah melacak kedua jalur sekaligus, sehingga `stage` tidak
     *     boleh lagi memaksa memilih salah satunya.
     *
     * Kolom `achievement` & `status` yang lama dibuang, bukan disimpan
     * berdampingan, supaya tidak ada dua sumber kebenaran untuk hal yang sama.
     * Aman: ketiga tabel masih kosong di produksi maupun lokal saat migrasi
     * ini dibuat.
     */
    public function up(): void
    {
        Schema::table('monthly_target_students', function (Blueprint $table) {
            // Jalur Tahsin: mis. target "Ummi 6", capaian "Ummi 3 Hal 36".
            $table->string('tahsin_target')->nullable()->after('student_id');
            $table->string('tahsin_achievement')->nullable()->after('tahsin_target');
            $table->string('tahsin_status')->default('belum')->after('tahsin_achievement');
            // Jalur Tahfidz: mis. target "Asy Syams", capaian "Al Fajr".
            $table->string('tahfidz_target')->nullable()->after('tahsin_status');
            $table->string('tahfidz_achievement')->nullable()->after('tahfidz_target');
            $table->string('tahfidz_status')->default('belum')->after('tahfidz_achievement');
        });

        Schema::table('monthly_target_students', function (Blueprint $table) {
            $table->dropColumn(['achievement', 'status']);
        });

        Schema::table('monthly_targets', function (Blueprint $table) {
            // Target kelas turun pangkat menjadi catatan bersama yang opsional,
            // sebab targetnya kini melekat pada tiap santri.
            $table->text('target')->nullable()->change();
            // Kop berkas menyebut semesternya sendiri. Sengaja tidak dihitung
            // dari bulan: pada berkas contoh, "Januari 2026" pada TP 2025-2026
            // masih ditulis Semester Ganjil, dan perhitungan otomatis akan
            // berbeda dari kebiasaan mereka.
            $table->unsignedTinyInteger('semester')->nullable()->after('month');
        });

        Schema::table('quran_classes', function (Blueprint $table) {
            $table->string('stage')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('monthly_target_students', function (Blueprint $table) {
            $table->text('achievement')->nullable();
            $table->string('status')->default('belum');
            $table->dropColumn([
                'tahsin_target', 'tahsin_achievement', 'tahsin_status',
                'tahfidz_target', 'tahfidz_achievement', 'tahfidz_status',
            ]);
        });

        Schema::table('monthly_targets', function (Blueprint $table) {
            $table->dropColumn('semester');
        });
    }
};
