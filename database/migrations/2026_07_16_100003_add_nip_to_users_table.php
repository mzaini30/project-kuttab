<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data pegawai untuk penandatangan rapot: NITP (nomor induk) & jabatan.
     * Wali kelas, kepala kuttab, koordinator/guru Qur'an, & penguji adalah users.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nip')) {
                $table->string('nip')->nullable()->after('phone');  // NITP
            }
            if (! Schema::hasColumn('users', 'position')) {
                $table->string('position')->nullable()->after('nip'); // Jabatan
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['nip', 'position'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
