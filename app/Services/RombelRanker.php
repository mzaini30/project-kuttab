<?php

namespace App\Services;

use App\Models\ReportCard;
use App\Models\Rombel;

class RombelRanker
{
    /**
     * Hitung & simpan peringkat rapot untuk seluruh santri dalam satu rombel
     * pada periode tertentu (semester + jenis rapot).
     *
     * Peringkat dihitung dari nilai patokan: rata-rata lembar Olah Nilai
     * Mapel (score_sheets), fallback nilai rapot (grades) per mapel.
     * Rapot tanpa nilai sama sekali dilewati (peringkat tetap null).
     *
     * Nilai rata-rata yang sama mendapat peringkat sama, dan peringkat
     * berikutnya melompat sesuai jumlah yang seri (standard competition
     * ranking: 1, 2, 2, 4). Sekaligus menautkan rapot ke rombel (rombel_id).
     *
     * @param  int     $semester 1 (Ganjil) atau 2 (Genap)
     * @param  string  $type     'semester' | 'mid'
     * @return int     jumlah rapot yang diberi peringkat
     */
    public function rankRombel(Rombel $rombel, int $semester, string $type = 'semester'): int
    {
        $studentIds = $rombel->students()->pluck('students.id');

        if ($studentIds->isEmpty()) {
            return 0;
        }

        $cards = ReportCard::query()
            ->whereIn('student_id', $studentIds)
            ->where('academic_year', $rombel->academic_year)
            ->where('semester', $semester)
            ->where('type', $type)
            ->get()
            ->filter(fn (ReportCard $card): bool => $card->reference_average !== null)
            // Rata-rata tertinggi = peringkat 1.
            ->sortByDesc(fn (ReportCard $card): float => (float) $card->reference_average)
            ->values();

        $rank = 0;
        $position = 0;
        $previousAvg = null;

        foreach ($cards as $card) {
            $position++;
            $avg = round((float) $card->reference_average, 1);

            if ($previousAvg === null || $avg < $previousAvg) {
                $rank = $position;
                $previousAvg = $avg;
            }

            $card->forceFill([
                'rombel_id' => $rombel->id,
                'rank' => $rank,
            ])->save();
        }

        return $cards->count();
    }
}
