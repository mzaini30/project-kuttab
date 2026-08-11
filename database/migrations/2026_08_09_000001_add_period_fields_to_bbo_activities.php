<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lembar BBO asli berjalan satu periode ("3 Agustus s.d 3 September 2026"),
     * bukan satu tanggal, dan kop-nya menyebut daftar mapel yang dicakup
     * ("Mapel Kisah, Syu'abul Iman, dan Matematika").
     *
     * `assigned_on` dipakai ulang sebagai awal periode; `due_on` tetap tanggal
     * pengembalian lembar. Migrasi ALTER baru, bukan menyunting migrasi lama —
     * yang lama sudah Ran di produksi dan suntingannya tidak akan ikut ter-apply.
     */
    public function up(): void
    {
        Schema::table('bbo_activities', function (Blueprint $table) {
            if (! Schema::hasColumn('bbo_activities', 'period_end')) {
                $table->date('period_end')->nullable()->after('assigned_on');
            }

            if (! Schema::hasColumn('bbo_activities', 'subject_line')) {
                $table->string('subject_line')->nullable()->after('title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bbo_activities', function (Blueprint $table) {
            $table->dropColumn(['period_end', 'subject_line']);
        });
    }
};
