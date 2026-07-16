<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengelompokan mata pelajaran sesuai rapot Kuttab:
     * Muatan Khusus, Tsaqofah, Murofaqot, Qur'an. Plus urutan tampil.
     *
     * Idempoten: aman untuk fresh migrate & DB inkremental (produksi).
     */
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'category')) {
                // muatan_khusus | tsaqofah | murofaqot | quran
                $table->string('category')->nullable()->after('name');
            }
            if (! Schema::hasColumn('subjects', 'sort_order')) {
                $table->unsignedSmallInteger('sort_order')->default(0)->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            foreach (['category', 'sort_order'] as $column) {
                if (Schema::hasColumn('subjects', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
