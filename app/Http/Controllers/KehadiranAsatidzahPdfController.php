<?php

namespace App\Http\Controllers;

use App\Filament\Resources\TeacherAttendanceResource;
use App\Models\TeacherAttendancePeriod;
use App\Models\User;
use App\Services\AccessControl;
use App\Services\TeacherAttendanceRecap;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $rekap = $this->rekapData($request);

        $pdf = Pdf::loadView('kehadiran-asatidzah.rekap', $rekap)
            // Kolom kegiatannya banyak (lihat TeacherAttendanceDay::ACTIVITY_GROUPS),
            // jadi lembarnya lanskap supaya seluruhnya muat selebar halaman.
            ->setPaper('a4', 'landscape');

        $filename = Str::slug(
            'rekap kehadiran asatidzah '.$rekap['start']->translatedFormat('F Y')
        ).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Rekap siklus yang sama dalam bentuk berkas Excel (.xlsx).
     *
     * Kolom dan angkanya sama persis dengan cetakan PDF — keduanya membaca
     * {@see TeacherAttendanceRecap}.
     */
    public function rekapExcel(Request $request): StreamedResponse
    {
        $this->authorizeRekap();

        $rekap = $this->rekapData($request);

        $filename = Str::slug(
            'rekap kehadiran asatidzah '.$rekap['start']->translatedFormat('F Y')
        ).'.xlsx';

        return response()->streamDownload(function () use ($rekap): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $tebal = (new Style)->setFontBold();

            $writer->addRow(Row::fromValues(['REKAP KEHADIRAN ASATIDZAH'], $tebal));
            $writer->addRow(Row::fromValues(['KUTTAB BAITUL IZZAH'], $tebal));
            $writer->addRow(Row::fromValues([
                'Siklus '.$rekap['start']->translatedFormat('j F Y')
                    .' - '.$rekap['end']->translatedFormat('j F Y'),
            ]));
            $writer->addRow(Row::fromValues(['']));

            $writer->addRow(Row::fromValues(
                array_merge(['No', 'Nama Asatidzah'], array_values($rekap['columns']), ['Keterangan']),
                $tebal
            ));

            foreach ($rekap['rows'] as $i => $row) {
                $writer->addRow(Row::fromValues(array_merge(
                    [$i + 1, $row['nama']],
                    array_map(
                        fn (string $key): int => $row['angka'][$key],
                        array_keys($rekap['columns'])
                    ),
                    [$row['keterangan']]
                )));
            }

            if ($rekap['rows']->isNotEmpty()) {
                $writer->addRow(Row::fromValues(array_merge(
                    ['', 'Jumlah'],
                    array_map(
                        fn (string $key): int => $rekap['totals'][$key],
                        array_keys($rekap['columns'])
                    ),
                    ['']
                ), $tebal));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Bahan rekap satu siklus, dipakai bersama cetakan PDF dan Excel.
     *
     * @return array<string, mixed>
     */
    protected function rekapData(Request $request): array
    {
        $service = app(TeacherAttendanceRecap::class);

        return $service->forCycle($service->anchorFrom($request->query('siklus')));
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
