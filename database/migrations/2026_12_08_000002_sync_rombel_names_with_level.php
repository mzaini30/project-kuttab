<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('rombels')->whereNotNull('level')->update([
            'name' => DB::raw('level'),
        ]);
    }

    public function down(): void
    {
        // Nama lama tidak dapat dipulihkan tanpa histori perubahan.
    }
};
