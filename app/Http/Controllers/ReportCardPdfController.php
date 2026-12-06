<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesReportAccess;
use App\Models\ReportCard;
use App\Models\TahfidzReport;
use App\Models\TahsinReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ReportCardPdfController extends Controller
{
    use AuthorizesReportAccess;

    /**
     * Cetak rapot akademik (Leger) sebagai PDF.
     */
    public function akademik(ReportCard $reportCard): Response
    {
        $this->authorizeStudentAccess($reportCard->student_id);

        $reportCard->load([
            'student',
            'grades.subject',
            'homeroomTeacher',
            'principal',
        ]);

        return $this->stream('raport.akademik', $reportCard, 'rapot');
    }

    /**
     * Cetak Deskripsi Hasil Belajar Santri (naratif per mapel) sebagai PDF.
     */
    public function deskripsi(ReportCard $reportCard): Response
    {
        $this->authorizeStudentAccess($reportCard->student_id);

        $reportCard->load([
            'student',
            'grades.subject',
            'rombel.homeroomTeacher',
            'rombel.assistantTeacher',
            'homeroomTeacher',
            'principal',
        ]);

        return $this->stream('raport.deskripsi', $reportCard, 'deskripsi nilai');
    }

    /**
     * Cetak rapot MID semester (Laporan Nilai MID) sebagai PDF.
     * Menyertakan ringkasan Qur'an (Tahsin & Tahfidz) periode yang sama bila ada.
     */
    public function mid(ReportCard $reportCard): Response
    {
        $this->authorizeStudentAccess($reportCard->student_id);

        $reportCard->load([
            'student',
            'grades.subject',
            'homeroomTeacher',
            'rombel.homeroomTeacher',
            'rombel.assistantTeacher',
        ]);

        $period = [
            'student_id' => $reportCard->student_id,
            'semester' => $reportCard->semester,
            'academic_year' => $reportCard->academic_year,
        ];

        $tahsin = TahsinReport::where($period)->with('assessments')->first();
        $tahfidz = TahfidzReport::where($period)->with('details')->first();

        return $this->stream('raport.mid', $reportCard, 'rapot mid', compact('tahsin', 'tahfidz'));
    }

    /**
     * Render view rapot ke PDF A4 dan stream ke browser.
     *
     * @param  array<string, mixed>  $extra
     */
    protected function stream(string $view, ReportCard $report, string $prefix, array $extra = []): Response
    {
        $pdf = Pdf::loadView($view, ['report' => $report] + $extra)
            ->setPaper('a4', 'portrait');

        $filename = Str::slug(
            trim(($report->student?->name ?? 'santri')
                ." {$prefix} ".$report->semester_label
                .' '.$report->academic_year)
        ).'.pdf';

        return $pdf->stream($filename);
    }
}
