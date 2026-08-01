<?php

namespace App\Http\Controllers;

use App\Models\ScoreSheet;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak Jurnal Pembelajaran Guru Mapel — sepadan berkas
 * "Jurnal Pembelajaran Guru Mapel.docx".
 */
class JurnalPdfController extends Controller
{
    public function cetak(ScoreSheet $scoreSheet): Response
    {
        $this->authorizeSheet($scoreSheet);

        $scoreSheet->load([
            'subject',
            'tutor',
            'rombel',
            'journalEntries.absences.student',
        ]);

        // Jurnal cetak sudah bernomor 1–14; baris kosong tetap ikut tercetak
        // supaya bisa dilengkapi dengan tangan bila perlu.
        $rows = max(
            ScoreSheet::JOURNAL_MEETINGS,
            (int) $scoreSheet->journalEntries->max('meeting_no')
        );

        $pdf = Pdf::loadView('jurnal.index', [
            'sheet' => $scoreSheet,
            'entries' => $scoreSheet->journalEntries->keyBy('meeting_no'),
            'rows' => $rows,
            'signDate' => $this->signDate($scoreSheet),
        ])->setPaper('a4', 'portrait');

        $filename = Str::slug(
            trim('jurnal pembelajaran '.($scoreSheet->subject?->name ?? 'mapel')
                .' '.($scoreSheet->rombel?->name ?? '')
                .' '.$scoreSheet->semester_label.' '.$scoreSheet->academic_year)
        ).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Bulan & tahun pada baris tanda tangan.
     *
     * Mengikuti berkas asli yang tertulis "Samarinda, ...... Desember 2026":
     * akhir semester ganjil jatuh di Desember tahun pertama, semester genap
     * di Juni tahun kedua pada tahun ajaran.
     */
    protected function signDate(ScoreSheet $sheet): string
    {
        $years = explode('/', (string) $sheet->academic_year);

        if ($sheet->semester == 1) {
            return 'Desember '.trim($years[0] ?? '');
        }

        return 'Juni '.trim($years[1] ?? $years[0] ?? '');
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
            'Anda tidak memiliki akses ke jurnal lembar ini.'
        );
    }
}
