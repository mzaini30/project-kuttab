<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesReportAccess;
use App\Models\TahfidzReport;
use App\Models\TahsinReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class QuranReportPdfController extends Controller
{
    use AuthorizesReportAccess;

    /**
     * Rapot Qur'an Tahsin (aspek penilaian: Adab/Tahsin/Tahfidz).
     */
    public function tahsin(TahsinReport $tahsinReport): Response
    {
        $this->authorizeStudentAccess($tahsinReport->student_id);

        $tahsinReport->load(['student', 'assessments', 'coordinator', 'teacher']);

        return $this->stream('raport.tahsin', $tahsinReport, 'rapot quran', $tahsinReport->semester_label, $tahsinReport->academic_year);
    }

    /**
     * Rapot Tahfidz (capaian hafalan + detail surah).
     */
    public function tahfidz(TahfidzReport $tahfidzReport): Response
    {
        $this->authorizeStudentAccess($tahfidzReport->student_id);

        $tahfidzReport->load(['student', 'details', 'coordinator', 'examiner']);

        return $this->stream('raport.tahfidz', $tahfidzReport, 'rapot tahfidz', $tahfidzReport->semester_label, $tahfidzReport->academic_year);
    }

    /**
     * Lampiran Form Juziyah (nilai per surah dalam satu juz).
     */
    public function juziyah(TahfidzReport $tahfidzReport): Response
    {
        $this->authorizeStudentAccess($tahfidzReport->student_id);

        $tahfidzReport->load(['student', 'details', 'examiner']);

        return $this->stream('raport.juziyah', $tahfidzReport, 'form juziyah', $tahfidzReport->semester_label, $tahfidzReport->academic_year);
    }

    /**
     * Render view rapot ke PDF A4 dan stream ke browser.
     */
    protected function stream(string $view, object $report, string $prefix, string $semester, string $year): Response
    {
        $pdf = Pdf::loadView($view, ['report' => $report])
            ->setPaper('a4', 'portrait');

        $filename = Str::slug(
            trim(($report->student?->name ?? 'santri')." {$prefix} {$semester} {$year}")
        ).'.pdf';

        return $pdf->stream($filename);
    }
}
