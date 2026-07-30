<?php

namespace App\Http\Controllers;

use App\Models\ScoreSheet;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak lembar Olah Nilai Mapel: rekap perhitungan & daftar nilai rapot.
 */
class ScoreSheetPdfController extends Controller
{
    /**
     * Sheet "Rekap" — seluruh komponen nilai + nilai akhir akademik.
     */
    public function rekap(ScoreSheet $scoreSheet): Response
    {
        $this->authorizeSheet($scoreSheet);

        return $this->stream($scoreSheet, 'olah-nilai.rekap', 'rekap nilai', 'landscape');
    }

    /**
     * Sheet "RAPORT" — nilai rapot, keterangan, dan deskripsi capaian.
     */
    public function raport(ScoreSheet $scoreSheet): Response
    {
        $this->authorizeSheet($scoreSheet);

        return $this->stream($scoreSheet, 'olah-nilai.raport', 'nilai rapot', 'portrait');
    }

    /**
     * Super admin bebas; tutor hanya lembar yang ia ampu.
     */
    protected function authorizeSheet(ScoreSheet $sheet): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        if ($user->isSuperAdmin()) {
            return;
        }

        abort_unless(
            $user->isTutor() && $sheet->tutor_id === $user->id,
            Response::HTTP_FORBIDDEN,
            'Anda tidak memiliki akses ke lembar nilai ini.'
        );
    }

    protected function stream(ScoreSheet $sheet, string $view, string $prefix, string $orientation): Response
    {
        $sheet->load(['subject', 'tutor', 'rombel.campus', 'rows.student']);

        // Urutkan sesuai daftar hadir (nama santri).
        $rows = $sheet->rows->sortBy(fn ($row): string => $row->student?->name ?? '')->values();

        $pdf = Pdf::loadView($view, ['sheet' => $sheet, 'rows' => $rows])
            ->setPaper('a4', $orientation);

        $filename = Str::slug(
            trim($prefix.' '.($sheet->subject?->name ?? 'mapel')
                .' '.($sheet->rombel?->name ?? '')
                .' '.$sheet->semester_label.' '.$sheet->academic_year)
        ).'.pdf';

        return $pdf->stream($filename);
    }
}
