<?php

namespace App\Http\Controllers;

use App\Filament\Resources\BboActivityResource;
use App\Models\BboActivity;
use App\Models\BboReport;
use App\Models\User;
use App\Services\AccessControl;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak lembar Belajar Bersama Orangtua (BBO), sepadan berkas "BBO- 3A.pdf".
 *
 * Lembarnya per santri — poin A.2 menyebut nama ananda beserta target tahsin
 * dan hafalannya sendiri — jadi cetak sekelas berarti satu berkas berisi
 * banyak lembar, bukan satu lembar untuk semua.
 */
class BboPdfController extends Controller
{
    /**
     * Satu lembar untuk satu santri.
     */
    public function santri(BboReport $report): Response
    {
        $activity = $report->activity()->with(['rombel', 'tasks'])->firstOrFail();

        $this->authorizeActivity($activity);

        $report->load('student');

        return $this->render($activity, collect([$report]), $report->student?->name);
    }

    /**
     * Seluruh santri rombel dalam satu berkas, urut nama.
     */
    public function rombel(BboActivity $activity): Response
    {
        $this->authorizeActivity($activity);

        $activity->load(['rombel', 'tasks']);

        $reports = $activity->reports()
            ->with('student')
            ->get()
            ->sortBy(fn (BboReport $report): string => $report->student?->name ?? '')
            ->values();

        abort_if($reports->isEmpty(), Response::HTTP_NOT_FOUND, 'Belum ada santri pada lembar BBO ini.');

        return $this->render($activity, $reports, $activity->rombel?->name);
    }

    /**
     * @param  Collection<int, BboReport>  $reports
     */
    protected function render(BboActivity $activity, $reports, ?string $penanda): Response
    {
        $pdf = Pdf::loadView('bbo.lembar', [
            'activity' => $activity,
            'reports' => $reports,
        ])->setPaper('a4', 'portrait');

        $filename = Str::slug(
            'bbo '.($penanda ?? 'lembar').' '.$activity->assigned_on?->translatedFormat('F Y')
        ).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Super admin bebas; peran yang dititipi menu BBO ikut boleh mencetak
     * seluruh lembar; tutor hanya lembar yang ia buat sendiri.
     *
     * Izin menunya yang jadi patokan, bukan daftar peran yang ditulis di sini —
     * kalau tidak, peran staf baru bisa melihat lembarnya di panel tapi ditolak
     * begitu menekan tombol Cetak.
     */
    protected function authorizeActivity(BboActivity $activity): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        if (app(AccessControl::class)->grantsAdminMenu(BboActivityResource::getSlug(), $user)) {
            return;
        }

        abort_unless(
            $user->isTutor() && $activity->tutor_id === $user->id,
            Response::HTTP_FORBIDDEN,
            'Anda tidak memberikan tugas BBO ini.'
        );
    }
}
