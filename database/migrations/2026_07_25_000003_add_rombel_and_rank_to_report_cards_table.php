<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautkan rapot ke rombel dan simpan hasil perhitungan peringkat.
     * - rombel_id : rombel santri saat rapot diterbitkan (untuk leger & scoping)
     * - rank      : peringkat dalam rombel pada periode rapot tsb.
     *
     * Idempoten (Schema::hasColumn) agar aman di prod yang migrasinya inkremental.
     */
    public function up(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            if (! Schema::hasColumn('report_cards', 'rombel_id')) {
                $table->foreignId('rombel_id')->nullable()->after('student_id')
                    ->constrained('rombels')->nullOnDelete();
            }
            if (! Schema::hasColumn('report_cards', 'rank')) {
                $table->unsignedSmallInteger('rank')->nullable()->after('academic_year');
            }
        });
    }

    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            if (Schema::hasColumn('report_cards', 'rombel_id')) {
                $table->dropConstrainedForeignId('rombel_id');
            }
            if (Schema::hasColumn('report_cards', 'rank')) {
                $table->dropColumn('rank');
            }
        });
    }
};
