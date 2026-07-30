<?php

namespace App\Console\Commands;

use App\Models\Rombel;
use App\Services\RombelRanker;
use Illuminate\Console\Command;

class RankReportCards extends Command
{
    protected $signature = 'report-cards:rank
        {--semester= : Semester 1 (Ganjil) atau 2 (Genap) — wajib}
        {--type=semester : Jenis rapot: semester | mid}
        {--year= : Filter tahun ajaran, mis. 2025/2026}
        {--rombel= : ID rombel tertentu (opsional; default semua rombel)}';

    protected $description = 'Hitung & simpan peringkat rapot per rombel.';

    public function handle(RombelRanker $ranker): int
    {
        $semester = (int) $this->option('semester');
        if (! in_array($semester, [1, 2], true)) {
            $this->error('Opsi --semester wajib bernilai 1 (Ganjil) atau 2 (Genap).');

            return self::FAILURE;
        }

        $type = $this->option('type') ?: 'semester';

        $query = Rombel::query();
        if ($id = $this->option('rombel')) {
            $query->whereKey($id);
        }
        if ($year = $this->option('year')) {
            $query->where('academic_year', $year);
        }

        $rombels = $query->get();
        if ($rombels->isEmpty()) {
            $this->warn('Tidak ada rombel yang cocok dengan filter.');

            return self::SUCCESS;
        }

        $total = 0;
        foreach ($rombels as $rombel) {
            $count = $ranker->rankRombel($rombel, $semester, $type);
            $total += $count;
            $this->line(sprintf(
                '  %s (%s): %d rapot diperingkat',
                $rombel->name ?: "Rombel #{$rombel->id}",
                $rombel->academic_year,
                $count
            ));
        }

        $this->info(sprintf(
            'Selesai. %d rapot diberi peringkat pada %d rombel (semester %d, %s).',
            $total,
            $rombels->count(),
            $semester,
            $type
        ));

        return self::SUCCESS;
    }
}
