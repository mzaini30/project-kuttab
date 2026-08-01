<?php

namespace App\Http\Controllers;

use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\User;
use App\Services\AttendanceRecap;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak Daftar Hadir Santri — matriks nama × tanggal satu bulan, sepadan
 * berkas "DAFTAR HADIR SANTRI ....xlsx".
 *
 * Isinya turunan dari presensi jurnal; tidak ada data kehadiran yang disimpan
 * khusus untuk cetakan ini.
 */
class DaftarHadirPdfController extends Controller
{
    public function cetak(Rombel $rombel, Request $request, AttendanceRecap $recap): Response
    {
        $this->authorizeRombel($rombel);

        $start = $this->month($request);

        $data = $recap->forRombel($rombel, $start, $start->copy()->endOfMonth());

        $pdf = Pdf::loadView('daftar-hadir.index', $data + [
            'rombel' => $rombel,
            'start' => $start,
            'days' => $start->daysInMonth,
        ])->setPaper('a4', 'landscape');

        $filename = Str::slug(
            'daftar hadir '.$rombel->name.' '.$start->translatedFormat('F Y')
        ).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Bulan yang dicetak, dari parameter `bulan` (YYYY-MM).
     */
    protected function month(Request $request): Carbon
    {
        $value = (string) $request->query('bulan');

        if (preg_match('/^\d{4}-\d{2}$/', $value) !== 1) {
            return now()->startOfMonth();
        }

        return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
    }

    /**
     * Super admin bebas; tutor hanya rombel yang ia ampu.
     */
    protected function authorizeRombel(Rombel $rombel): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        if ($user->isSuperAdmin()) {
            return;
        }

        $mengampu = ScoreSheet::query()
            ->where('tutor_id', $user->id)
            ->where('rombel_id', $rombel->getKey())
            ->exists();

        abort_unless(
            $user->isTutor() && $mengampu,
            Response::HTTP_FORBIDDEN,
            'Anda tidak mengampu rombel ini.'
        );
    }
}
