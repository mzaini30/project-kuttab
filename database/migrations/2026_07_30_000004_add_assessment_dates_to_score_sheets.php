<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tanggal penilaian per kolom, dipilih sendiri oleh guru — padanan baris
     * "tanggal" pada sheet Sikap & Akademik di berkas Excel.
     *
     * Disimpan di lembar (bukan di baris santri) karena satu tanggal berlaku
     * untuk seluruh santri pada pertemuan/penilaian yang sama.
     *
     * Idempoten via hasColumn agar aman untuk DB produksi yang inkremental.
     */
    public function up(): void
    {
        Schema::table('score_sheets', function (Blueprint $table) {
            if (! Schema::hasColumn('score_sheets', 'meeting_dates')) {
                $table->json('meeting_dates')->nullable()->after('academic_year');
            }
            if (! Schema::hasColumn('score_sheets', 'assignment_dates')) {
                $table->json('assignment_dates')->nullable()->after('meeting_dates');
            }
            if (! Schema::hasColumn('score_sheets', 'quiz_dates')) {
                $table->json('quiz_dates')->nullable()->after('assignment_dates');
            }
        });
    }

    public function down(): void
    {
        Schema::table('score_sheets', function (Blueprint $table) {
            foreach (['meeting_dates', 'assignment_dates', 'quiz_dates'] as $column) {
                if (Schema::hasColumn('score_sheets', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
