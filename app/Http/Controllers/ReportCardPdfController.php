<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesReportAccess;
use App\Models\ReportCard;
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

        $pdf = Pdf::loadView('raport.akademik', ['report' => $reportCard])
            ->setPaper('a4', 'portrait');

        $filename = Str::slug(
            trim(($reportCard->student?->name ?? 'santri')
                .' rapot '.$reportCard->semester_label
                .' '.$reportCard->academic_year)
        ).'.pdf';

        return $pdf->stream($filename);
    }
}
