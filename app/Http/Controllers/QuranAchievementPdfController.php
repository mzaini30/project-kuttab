<?php

namespace App\Http\Controllers;

use App\Models\MonthlyTarget;
use App\Models\MonthlyTargetStudent;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak Rekapitulasi Capaian Kelas Qur'an — sepadan berkas
 * "…_Laporan Capaian Kelas Quran.xlsx".
 *
 * Satu lembar per halaqah per bulan, memuat seluruh santrinya sekaligus.
 */
class QuranAchievementPdfController extends Controller
{
    public function cetak(MonthlyTarget $target): Response
    {
        $target->load('quranClass.teacher');

        $this->authorizeTarget($target);

        // Urut nama, seperti daftar pada berkas aslinya.
        $rows = $target->achievements()
            ->with('student')
            ->get()
            ->sortBy(fn (MonthlyTargetStudent $row): string => $row->student?->name ?? '')
            ->values();

        $pdf = Pdf::loadView('quran.capaian', [
            'target' => $target,
            'rows' => $rows,
        ])->setPaper('a4', 'landscape');

        $filename = Str::slug(
            'capaian quran '.($target->quranClass?->name ?? 'halaqah').' '.$target->period_label
        ).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Super admin bebas; tutor hanya halaqah yang ia ampu.
     */
    protected function authorizeTarget(MonthlyTarget $target): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        if ($user->isSuperAdmin()) {
            return;
        }

        abort_unless(
            $user->isTutor() && $target->quranClass?->teacher_id === $user->id,
            Response::HTTP_FORBIDDEN,
            'Anda tidak mengampu halaqah ini.'
        );
    }
}
