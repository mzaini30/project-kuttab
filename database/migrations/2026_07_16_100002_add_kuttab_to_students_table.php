<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tingkat "Kuttab" santri (mis. Awwal Alif, Awwal Ba', Tsaani, Khaamis Ba)
     * — berbeda dari grade_level (kelas SD) dan dipakai di semua jenis rapot.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'kuttab')) {
                $table->string('kuttab')->nullable()->after('grade_level');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'kuttab')) {
                $table->dropColumn('kuttab');
            }
        });
    }
};
