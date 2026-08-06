<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda reminder WA tagihan — mencegah reminder terkirim dobel di hari
     * yang sama saat scheduler jalan, dan menunjukkan riwayat singkat di tabel.
     */
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->timestamp('last_reminder_at')->nullable()->after('notes');
            $table->unsignedInteger('reminder_count')->default(0)->after('last_reminder_at');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['last_reminder_at', 'reminder_count']);
        });
    }
};
