<?php

namespace App\Http\Controllers;

use App\Models\ReportCard;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ReportCardPdfController extends Controller
{
    /**
     * Cetak rapot akademik (Leger) sebagai PDF.
     */
    public function akademik(ReportCard $reportCard): Response
    {
        $this->authorizeAccess($reportCard);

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

    /**
     * Batasi akses sesuai peran: tutor hanya siswa yang diampu,
     * orang tua hanya anaknya. Super admin bebas.
     */
    protected function authorizeAccess(ReportCard $reportCard): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        if ($user->isSuperAdmin()) {
            return;
        }

        if ($user->isTutor() && $user->taughtStudentIds()->contains($reportCard->student_id)) {
            return;
        }

        if ($user->isParent() && $user->childrenIds()->contains($reportCard->student_id)) {
            return;
        }

        abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses ke rapot ini.');
    }
}
