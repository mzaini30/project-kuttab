<?php

namespace App\Http\Controllers;

use App\Models\TeacherAttendancePeriod;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak Jurnal Kehadiran Asatidzah — sepadan berkas
 * "Jurnal Kehadiran Asatidzah.xlsx", satu lembar per guru per siklus 26–25.
 */
class KehadiranAsatidzahPdfController extends Controller
{
    /** Banyak baris pada berkas aslinya. */
    private const PRINTED_ROWS = 24;

    public function cetak(TeacherAttendancePeriod $period): Response
    {
        $this->authorizePeriod($period);

        $period->load(['user', 'days']);

        $pdf = Pdf::loadView('kehadiran-asatidzah.index', [
            'period' => $period,
            'days' => $period->days,
            // Baris kosong tetap ikut tercetak supaya lembar bisa dilengkapi
            // dengan tangan, seperti berkas aslinya yang sudah bernomor.
            'rows' => max(self::PRINTED_ROWS, $period->days->count()),
            'recap' => $period->recap(),
        ])->setPaper('a4', 'landscape');

        $filename = Str::slug(
            'jurnal kehadiran '.($period->user?->name ?? 'asatidzah').' '.$period->title
        ).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Jurnal kehadiran bersifat pribadi: super admin bebas, guru hanya
     * lembarnya sendiri.
     */
    protected function authorizePeriod(TeacherAttendancePeriod $period): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        if ($user->isSuperAdmin()) {
            return;
        }

        abort_unless(
            $period->user_id === $user->id,
            Response::HTTP_FORBIDDEN,
            'Jurnal kehadiran ini bukan milik Anda.'
        );
    }
}
