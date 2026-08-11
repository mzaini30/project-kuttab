<?php

namespace App\Http\Controllers;

use App\Filament\Resources\MonthlyTargetResource;
use App\Models\MonthlyTarget;
use App\Models\MonthlyTargetStudent;
use App\Models\User;
use App\Services\AccessControl;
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
     * Super admin bebas; peran yang dititipi menu Target Bulanan ikut boleh
     * mencetak seluruh halaqah; tutor hanya halaqah yang ia ampu.
     *
     * Izin menunya yang jadi patokan, bukan daftar peran yang ditulis di sini —
     * kalau tidak, peran staf baru bisa melihat capaiannya di panel tapi
     * ditolak begitu menekan tombol Cetak.
     */
    protected function authorizeTarget(MonthlyTarget $target): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        if (app(AccessControl::class)->grantsAdminMenu(MonthlyTargetResource::getSlug(), $user)) {
            return;
        }

        abort_unless(
            $user->isTutor() && $target->quranClass?->teacher_id === $user->id,
            Response::HTTP_FORBIDDEN,
            'Anda tidak mengampu halaqah ini.'
        );
    }
}
