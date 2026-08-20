<?php

namespace App\Http\Controllers;

use App\Filament\Resources\TeacherAttendanceResource;
use App\Models\TeacherAttendancePeriod;
use App\Models\User;
use App\Services\AccessControl;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

    /**
     * Rekap satu siklus — seluruh asatidzah sekaligus, satu baris per orang.
     *
     * Beda dari {@see cetak()}: itu satu lembar per guru; ini ringkasannya
     * lintas guru, jadi cakupannya lintas-pengguna dan hanya boleh dibuka
     * peran yang dititipi menu Jurnal Kehadiran Asatidzah di panel admin.
     */
    public function rekap(Request $request): Response
    {
        $this->authorizeRekap();

        [$start, $end] = TeacherAttendancePeriod::boundsFor($this->cycleAnchor($request));

        $periods = TeacherAttendancePeriod::query()
            ->whereDate('period_start', $start->toDateString())
            ->with(['user', 'days'])
            ->get()
            ->sortBy(fn (TeacherAttendancePeriod $period): string => $period->user?->name ?? '')
            ->values();

        $pdf = Pdf::loadView('kehadiran-asatidzah.rekap', [
            'start' => $start,
            'end' => $end,
            'periods' => $periods,
        ])->setPaper('a4', 'portrait');

        $filename = Str::slug(
            'rekap kehadiran asatidzah '.$start->translatedFormat('F Y')
        ).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Tanggal acuan siklus dari parameter `siklus` (Y-m-d, tanggal 26).
     * Jatuh ke siklus berjalan bila tak ada atau tak valid.
     */
    protected function cycleAnchor(Request $request): Carbon
    {
        $value = (string) $request->query('siklus');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return now();
        }

        return Carbon::createFromFormat('Y-m-d', $value);
    }

    /**
     * Rekap lintas guru hanya untuk peran yang dititipi menu ini di panel
     * admin — bukan status "isSuperAdmin bebas, sisanya milik sendiri" seperti
     * {@see authorizePeriod()}, sebab guru memang tidak boleh melihat
     * kehadiran guru lain sama sekali, walau lembarnya sendiri boleh.
     */
    protected function authorizeRekap(): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        abort_unless(
            app(AccessControl::class)->grantsAdminMenu(TeacherAttendanceResource::getSlug(), $user),
            Response::HTTP_FORBIDDEN
        );
    }
}
