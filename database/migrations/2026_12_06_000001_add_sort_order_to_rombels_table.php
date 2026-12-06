<?php

use App\Models\Rombel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rombels', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->after('name');
        });

        // Isi urutan awal mengikuti tingkat Kuttab (Tamhidi -> Saadis) lalu paralel (Alif -> Ta').
        $levelOrder = array_flip(Rombel::LEVELS);
        $paralelOrder = array_flip(Rombel::PARALELS);

        $rombels = DB::table('rombels')
            ->select('id', 'level', 'paralel', 'name')
            ->get()
            ->sortBy(fn ($r): array => [
                $levelOrder[$r->level] ?? 999,
                $paralelOrder[$r->paralel] ?? 999,
                $r->name ?? '',
                $r->id,
            ])
            ->values();

        foreach ($rombels as $index => $rombel) {
            DB::table('rombels')
                ->where('id', $rombel->id)
                ->update(['sort_order' => $index + 1]);
        }
    }

    public function down(): void
    {
        Schema::table('rombels', function (Blueprint $table): void {
            $table->dropColumn('sort_order');
        });
    }
};
