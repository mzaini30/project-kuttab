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
            'rombel.homeroomTeacher',
            'rombel.assistantTeacher',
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
    public function cetakSemua(Request $request): Response|View
    {
        // Dompdf merender seluruh bundle dalam satu proses; rapot banyak butuh heap
        // lebih besar dari limit PHP web default 128M.
        if (function_exists('ini_set')) {
            ini_set('memory_limit', '512M');
        }

        $ids = $this->parseIds($request);

        // Tanpa ids, cetak semua rapot yang boleh diakses user.
        $cards = ReportCard::query()
            ->when($ids !== [], fn ($query) => $query->whereKey($ids))
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->orderBy('id')
            ->get();
        abort_if($cards->isEmpty(), 404, 'Tidak ada rapot untuk dicetak.');
        foreach ($cards as $card) {
            $this->authorizeStudentAccess($card->student_id);
        }

        $tanggal = PrintDate::format($request);
        $token = (string) $request->query('token', '');
        $part = max(0, (int) $request->query('part', 0));
        $chunkSize = 3;
        $totalParts = (int) ceil($cards->count() / $chunkSize);
        $slug = Str::slug('rapot-'.$cards->count().'-santri').'-'.now()->format('Ymd');

        // Tanpa token: halaman proses. Browser memicu tiap bagian, server gabungkan,
        // lalu browser mengunduh satu PDF utuh.
        if ($token === '' && $totalParts > 1) {
            $token = (string) Str::uuid();

            return view('raport.cetak-semua', [
                'total' => $cards->count(),
                'totalParts' => $totalParts,
                'token' => $token,
                'query' => $request->query(),
            ]);
        }

        $cards = $cards->slice(($part - 1) * $chunkSize, $chunkSize)->values();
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
                    'rombel.homeroomTeacher',
                    'rombel.assistantTeacher',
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

        $chunkPdf = Pdf::loadView('raport.bundle', ['items' => $items])
            ->setPaper([0, 0, 595.28, 935.43], 'portrait') // F4 (210×330mm), sama seperti rapot Qur'an
            ->output();

        // Satu bagian saja: langsung unduh.
        if ($token === '' || $totalParts === 1) {
            return response($chunkPdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$slug.'.pdf"',
            ]);
        }

        $dir = storage_path('app/rapot-chunks/'.$token);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir.'/'.$part.'.pdf', $chunkPdf);

        // Bagian terakhir: gabungkan semua bagian jadi satu PDF lalu hapus sementara.
        if ($part === $totalParts) {
            $merger = new \setasign\Fpdi\Fpdi;
            for ($i = 1; $i <= $totalParts; $i++) {
                $path = $dir.'/'.$i.'.pdf';
                $pages = $merger->setSourceFile($path);
                for ($page = 1; $page <= $pages; $page++) {
                    $template = $merger->importPage($page);
                    $size = $merger->getTemplateSize($template);
                    $merger->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $merger->useTemplate($template);
                }
            }

            $merged = $merger->Output('S');
            array_map('unlink', glob($dir.'/*.pdf') ?: []);
            @rmdir($dir);

            return response($merged, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$slug.'.pdf"',
            ]);
        }

        return response()->json(['ok' => true, 'part' => $part, 'total' => $totalParts]);
    }

    /**
     * Render view rapot ke PDF F4 dan stream ke browser; kop memakai tanggal query `tanggal` bila ada.
     *
     * @param  array<string, mixed>  $extra
     */
    protected function stream(Request $request, string $view, ReportCard $report, string $prefix, array $extra = []): Response
    {
        $pdf = Pdf::loadView($view, ['report' => $report, 'tanggal' => PrintDate::format($request)] + $extra)
            ->setOption('chroot', [base_path(), storage_path('fonts'), sys_get_temp_dir()])
            ->setPaper([0, 0, 595.28, 935.43], 'portrait'); // F4 (210×330mm)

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
