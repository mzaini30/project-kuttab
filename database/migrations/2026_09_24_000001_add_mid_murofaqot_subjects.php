<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Mapel Murofaqot rapot MID Semester yang belum ada di data lama. */
    private const NAMES = ['Calis', 'Berhitung', 'Kreatifitas'];

    public function up(): void
    {
        $sortOrder = (int) DB::table('subjects')->max('sort_order');

        foreach (self::NAMES as $name) {
            if (DB::table('subjects')->where('name', $name)->exists()) {
                continue;
            }

            DB::table('subjects')->insert([
                'name' => $name,
                'category' => 'murofaqot',
                'sort_order' => ++$sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('subjects')
            ->whereIn('name', self::NAMES)
            ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('grades')->whereColumn('grades.subject_id', 'subjects.id'))
            ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('score_sheets')->whereColumn('score_sheets.subject_id', 'subjects.id'))
            ->delete();
    }
};
