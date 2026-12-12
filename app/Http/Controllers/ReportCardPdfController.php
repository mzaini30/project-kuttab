<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesReportAccess;
use App\Models\ReportCard;
use App\Models\TahfidzReport;
use App\Models\TahsinReport;
use App\Support\PrintDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ReportCardPdfController extends Controller
{
    use AuthorizesReportAccess;

    /**
     * Cetak rapot akademik (Leger) sebagai PDF.
     */
    public function akademik(Request $request, ReportCard $reportCard): Response
    {
        $this->authorizeStudentAccess($reportCard->student_id);

        $reportCard->load([
            'student',
            'grades.subject',
            'homeroomTeacher',
            'principal',
        ]);

        return $this->stream($request, 'raport.akademik', $reportCard, 'rapot');
    }

    /**
     * Cetak Deskripsi Hasil Belajar Santri (naratif per mapel) sebagai PDF.
     */
    public function deskripsi(Request $request, ReportCard $reportCard): Response
    {
        $this->authorizeStudentAccess($reportCard->student_id);

        $reportCard->load([
            'student',
            'grades.subject',
            'rombel.homeroomTeacher',
            'rombel.assistantTeacher',
            'homeroomTeacher',
            'principal',
        ]);

        return $this->stream($request, 'raport.deskripsi', $reportCard, 'deskripsi nilai');
    }

    /**
     * Cetak rapot MID semester (Laporan Nilai MID) sebagai PDF.
     * Menyertakan ringkasan Qur'an (Tahsin & Tahfidz) periode yang sama bila ada.
     */
    public function mid(Request $request, ReportCard $reportCard): Response
    {
        $this->authorizeStudentAccess($reportCard->student_id);

        $reportCard->load([
            'student',
            'grades.subject',
            'homeroomTeacher',
            'rombel.homeroomTeacher',
            'rombel.assistantTeacher',
        ]);

        $period = [
            'student_id' => $reportCard->student_id,
            'semester' => $reportCard->semester,
            'academic_year' => $reportCard->academic_year,
        ];

        $tahsin = TahsinReport::where($period)->with('assessments')->first();
        $tahfidz = TahfidzReport::where($period)->with('details')->first();

        return $this->stream($request, 'raport.mid', $reportCard, 'rapot mid', compact('tahsin', 'tahfidz'));
    }

    /**
     * Halaman pemilih tanggal sebelum cetak PDF rapot.
     * Param: `card` + `target` (mid|akademik|deskripsi) untuk satu rapot,
     * atau `ids` (csv) untuk cetak semua sekaligus.
     */
    public function pilihTanggal(Request $request): View
    {
        $target = in_array($request->query('target'), ['mid', 'akademik', 'deskripsi', 'semua'], true)
            ? (string) $request->query('target')
            : 'semua';
        $cardId = (int) $request->query('card', 0);
        $ids = $this->parseIds($request);

        if ($cardId > 0 && $target !== 'semua') {
            $card = ReportCard::query()->findOrFail($cardId);
            $this->authorizeStudentAccess($card->student_id);

            $routeName = match ($target) {
                'mid' => 'raport.mid',
                'akademik' => 'raport.akademik',
                default => 'raport.deskripsi',
            };

            return view('raport.pilih-tanggal', [
                'studentName' => $card->student?->name ?? 'Santri',
                'cetakUrl' => route($routeName, $card),
                'judul' => "Cetak PDF {$card->student?->name}",
            ]);
        }

        $cards = $ids === []
            ? collect()
            : ReportCard::query()->whereKey($ids)->get();
        foreach ($cards as $card) {
            $this->authorizeStudentAccess($card->student_id);
        }

        return view('raport.pilih-tanggal', [
            'studentName' => '',
            'cetakUrl' => $cards->isEmpty() ? '' : route('raport.cetak-semua', ['ids' => implode(',', $cards->modelKeys())]),
            'judul' => $cards->isEmpty() ? 'Cetak Semua PDF Rapot' : "Cetak Semua PDF Rapot ({$cards->count()} santri)",
        ]);
    }

    /**
     * Cetak semua rapot terpilih menjadi satu berkas PDF.
     */
    public function cetakSemua(Request $request): Response
    {
        $ids = $this->parseIds($request);
        abort_unless($ids !== [], 404);

        $cards = ReportCard::query()
            ->whereKey($ids)
            ->orderBy(['academic_year' => 'desc', 'semester' => 'desc', 'id' => 'asc'])
            ->get();
        foreach ($cards as $card) {
            $this->authorizeStudentAccess($card->student_id);
        }

        $tanggal = PrintDate::format($request);
        $items = [];
        foreach ($cards as $card) {
            if ($card->type === 'mid') {
                $card->load([
                    'student',
                    'grades.subject',
                    'homeroomTeacher',
                    'rombel.homeroomTeacher',
                    'rombel.assistantTeacher',
                ]);

                $period = [
                    'student_id' => $card->student_id,
                    'semester' => $card->semester,
                    'academic_year' => $card->academic_year,
                ];

                $items[] = [
                    'view' => 'raport.mid',
                    'data' => [
                        'report' => $card,
                        'tahsin' => TahsinReport::where($period)->with('assessments')->first(),
                        'tahfidz' => TahfidzReport::where($period)->with('details')->first(),
                        'tanggal' => $tanggal,
                    ],
                ];
            } else {
                $card->load([
                    'student',
                    'grades.subject',
                    'homeroomTeacher',
                    'principal',
                ]);

                $items[] = [
                    'view' => 'raport.akademik',
                    'data' => [
                        'report' => $card,
                        'tanggal' => $tanggal,
                    ],
                ];
            }
        }

        $slug = Str::slug('rapot-' . $cards->count() . '-santri') . '-' . now()->format('Ymd');

        return Pdf::loadView('raport.bundle', ['items' => $items])
            ->setPaper('a4', 'portrait')
            ->stream($slug.'.pdf');
    }

    /**
     * Render view rapot ke PDF A4 dan stream ke browser; kop memakai tanggal query `tanggal` bila ada.
     *
     * @param  array<string, mixed>  $extra
     */
    protected function stream(Request $request, string $view, ReportCard $report, string $prefix, array $extra = []): Response
    {
        $pdf = Pdf::loadView($view, ['report' => $report, 'tanggal' => PrintDate::format($request)] + $extra)
            ->setPaper('a4', 'portrait');

        $filename = Str::slug(
            trim(($report->student?->name ?? 'santri')
                ." {$prefix} ".$report->semester_label
                .' '.$report->academic_year)
        ).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Parse parameter query `ids` (csv angka) menjadi daftar id unik.
     */
    private function parseIds(Request $request): array
    {
        return collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn (string $v): int => (int) trim($v))
            ->filter(fn (int $v): bool => $v > 0)
            ->unique()
            ->values()
            ->all();
    }
}
