<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peran pengguna sebagai data, supaya pengelola bisa menambah peran baru
     * (mis. Bendahara) tanpa mengubah kode.
     *
     * `users.role` tetap menyimpan string yang sama dengan `roles.key`, jadi
     * tidak ada data pengguna yang perlu dipindahkan dan seluruh pengecekan
     * lama (isSuperAdmin, isTutor, ...) tetap berlaku apa adanya.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            // Sama persis dengan nilai kolom users.role.
            $table->string('key')->unique();
            $table->string('name');
            $table->string('description')->nullable();
            // Panel yang boleh dimasuki peran ini: admin / guru / ortu.
            // Null = tidak punya akses panel mana pun (mis. peran Siswa).
            $table->string('panel')->nullable();
            // Peran bawaan sistem: tidak boleh dihapus dan key-nya tidak boleh diubah.
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        // Empat peran yang selama ini hardcoded, dipindahkan apa adanya
        // supaya perilaku sebelum & sesudah migrasi ini identik.
        DB::table('roles')->insert([
            [
                'key' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Akses penuh ke seluruh modul.',
                'panel' => 'admin',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'tutor',
                'name' => 'Asatidz / Guru',
                'description' => 'Mengajar, menilai, dan mengisi jurnal.',
                'panel' => 'guru',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'parent',
                'name' => 'Orang Tua / Wali',
                'description' => 'Memantau perkembangan dan tagihan anaknya.',
                'panel' => 'ortu',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'student',
                'name' => 'Santri',
                'description' => 'Belum memiliki akses panel.',
                'panel' => null,
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
