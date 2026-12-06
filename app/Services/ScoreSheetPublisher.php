<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\ScoreSheet;
use App\Models\ScoreSheetStudent;

/**
 * Menyalin hasil Olah Nilai Mapel ke Rapot Akademik.
 *
 * Untuk tiap santri pada lembar nilai: rapot periode yang sama dibuat bila
 * belum ada, lalu nilai mata pelajaran tersebut ditulis/ditimpa.
 *
 * - Jenis 'semester': Nilai Rapot hasil rumus (sikap + NAK) beserta deskripsi.
 * - Jenis 'mid': Nilai MID Semester apa adanya, tanpa rumus.
 *
 * Santri yang belum punya nilai untuk jenis tersebut dilewati.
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
            $score = $type === 'mid' ? $row->mid_score : $row->report_score;

            if ($score === null) {
                continue;
            }

            $reportCard = $this->reportCardFor($sheet, $row, $type);

            // Kolom nilai rapot berupa bilangan bulat 0–100.
            $values = ['score' => (int) round(max(0, min(100, $score)))];

            // Deskripsi capaian hanya milik rapot semester. Jangan menimpa
            // deskripsi yang sudah diisi terpisah bila lembar olah nilai kosong.
            if ($type !== 'mid' && filled($row->description)) {
                $values['note'] = $row->description;
            }

            Grade::updateOrCreate(
                [
                    'report_card_id' => $reportCard->id,
                    'subject_id' => $sheet->subject_id,
                ],
                $values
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
