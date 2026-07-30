<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bersihkan sisa unique index lama pada `report_cards`.
     *
     * Migrasi 2026_07_16_100004 seharusnya mengganti unique
     * (student_id, semester, academic_year) dengan versi yang menyertakan
     * `type`, tetapi `dropUnique` di sana dibungkus try/catch yang menelan
     * kegagalan. Di produksi drop tersebut gagal diam-diam sehingga KEDUA
     * index hidup berdampingan — akibatnya satu santri tidak bisa punya rapot
     * MID dan Semester sekaligus pada periode yang sama (error 1062).
     *
     * Migrasi ini idempoten: pada DB yang sudah benar (mis. hasil
     * migrate:fresh) tidak melakukan apa pun.
     */
    private const STALE_INDEX = 'report_cards_student_id_semester_academic_year_unique';

    private const CORRECT_INDEX = 'report_cards_unique';

    public function up(): void
    {
        $indexes = $this->indexNames();

        // Index yang benar harus ada lebih dulu, agar tabel tidak sempat
        // kehilangan proteksi duplikat.
        if (! in_array(self::CORRECT_INDEX, $indexes, true)) {
            Schema::table('report_cards', function (Blueprint $table) {
                $table->unique(
                    ['student_id', 'semester', 'academic_year', 'type'],
                    self::CORRECT_INDEX
                );
            });
        }

        if (in_array(self::STALE_INDEX, $indexes, true)) {
            Schema::table('report_cards', function (Blueprint $table) {
                $table->dropIndex(self::STALE_INDEX);
            });
        }
    }

    public function down(): void
    {
        if (in_array(self::STALE_INDEX, $this->indexNames(), true)) {
            return;
        }

        Schema::table('report_cards', function (Blueprint $table) {
            $table->unique(['student_id', 'semester', 'academic_year']);
        });
    }

    /**
     * @return array<int, string>
     */
    private function indexNames(): array
    {
        return array_map(
            fn (array $index): string => $index['name'],
            Schema::getIndexes('report_cards')
        );
    }
};
