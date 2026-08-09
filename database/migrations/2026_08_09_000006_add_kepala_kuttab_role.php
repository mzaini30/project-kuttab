<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Peran Kepala Kuttab — tampilannya hanya poin 1 spesifikasi (Dashboard).
     *
     * Tidak ada baris izin yang dibuat untuknya. Itu memang caranya: menu di
     * panel admin baru terbuka bila izinnya dicentang, sedangkan Dashboard
     * tidak pernah ikut dibatasi (tanpa itu panelnya jadi buntu). Hasilnya
     * Kepala Kuttab masuk /admin dan hanya melihat dashboard beserta seluruh
     * widget-nya: reminder kalender akademik, reminder kajian, pengumuman,
     * dan statistik.
     *
     * Ditandai bawaan sistem supaya tidak terhapus tanpa sengaja — kalau
     * perannya hilang, kepala kuttab kehilangan akses panel sama sekali.
     * Izinnya tetap bisa ditambah lewat menu Hak Akses bila kelak diperlukan.
     */
    public function up(): void
    {
        if (DB::table('roles')->where('key', 'kepala_kuttab')->exists()) {
            return;
        }

        DB::table('roles')->insert([
            'key' => 'kepala_kuttab',
            'name' => 'Kepala Kuttab',
            'description' => 'Hanya melihat dashboard: reminder kalender, kajian, pengumuman, dan statistik.',
            'panel' => 'admin',
            'is_system' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('roles')->where('key', 'kepala_kuttab')->delete();
    }
};
