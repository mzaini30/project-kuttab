<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pencatat data santri.
     *
     * Dibutuhkan sejak guru boleh memasukkan santrinya sendiri: daftar santri
     * di panel guru disaring per rombel yang ia tangani, sehingga santri yang
     * baru dibuat — dan belum masuk rombel mana pun — akan langsung hilang
     * dari pandangan pembuatnya. Kolom ini yang menahannya tetap terlihat.
     *
     * Idempoten via hasColumn agar aman untuk DB produksi yang inkremental.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('status')
                    ->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
        });
    }
};
