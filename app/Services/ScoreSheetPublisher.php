<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\ScoreSheet;
use App\Models\ScoreSheetStudent;

/**
 * Menyalin hasil Olah Nilai Mapel ke Rapot Akademik.
 *
 * Untuk tiap santri pada lembar nilai: rapot semester periode yang sama dibuat
 * bila belum ada, lalu nilai mata pelajaran tersebut ditulis/ditimpa beserta
 * deskripsi capaiannya. Santri yang belum punya nilai rapot dilewati.
 */
class ScoreSheetPublisher
{
    /**
     * @return int jumlah santri yang nilainya tersalin
     */
    public function publish(ScoreSheet $sheet, string $type = 'semester'): int
    {
        $sheet->loadMissing('rows.student');
        $published = 0;

        foreach ($sheet->rows as $row) {
            $score = $row->report_score;

            if ($score === null) {
                continue;
            }

            $reportCard = $this->reportCardFor($sheet, $row, $type);

            Grade::updateOrCreate(
                [
                    'report_card_id' => $reportCard->id,
                    'subject_id' => $sheet->subject_id,
                ],
                [
                    // Kolom nilai rapot berupa bilangan bulat 0–100.
                    'score' => (int) round(max(0, min(100, $score))),
                    'note' => $row->description,
                ]
            );

            $published++;
        }

        return $published;
    }

    protected function reportCardFor(ScoreSheet $sheet, ScoreSheetStudent $row, string $type): ReportCard
    {
        $reportCard = ReportCard::firstOrNew([
            'student_id' => $row->student_id,
            'type' => $type,
            'semester' => $sheet->semester,
            'academic_year' => $sheet->academic_year,
        ]);

        // Lengkapi tautan rombel bila rapot baru dibuat / belum berombel.
        if (! $reportCard->exists) {
            $reportCard->created_by = auth()->id();
        }

        $reportCard->rombel_id ??= $sheet->rombel_id;
        $reportCard->save();

        return $reportCard;
    }
}
