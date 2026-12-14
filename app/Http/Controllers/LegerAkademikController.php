<?php

namespace App\Http\Controllers;

use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\Student;
use App\Models\User;
use App\Support\PrintDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Leger Akademik — rekap nilai semester per rombel (format Leger 2A:
 * kolom mapel per kelompok kategori + jumlah/rata-rata/peringkat/kehadiran,
 * baris rata-rata kelas & nilai terendah/tertinggi, ttd kepala + wali kelas).
 */
class LegerAkademikController extends Controller
{
    /**
     * @return View Halaman leger akademik (filter + pratinjau tabel + tombol cetak).
     */
    public function index(Request $request): View
    {
        $rombels = Rombel::query()->ordered()->get();
        $academicYear = $this->resolveAcademicYear($request, $rombels);
        $semester = $this->resolveSemester($request);
        $rombelId = $this->resolveRombelId($request, $rombels);

        $groups = $this->buildGroups($rombels, $academicYear, $semester, $rombelId);

        return view('rapot-akademik.leger', [
            'rombels' => $rombels,
            'academicYears' => $rombels->pluck('academic_year')->filter()->unique()->sortDesc()->values(),
            'academicYear' => $academicYear,
            'semester' => $semester,
            'rombelId' => $rombelId,
            'groups' => $groups,
        ]);
    }

    /** Cetak Leger Akademik landscape F4 — satu halaman per rombel. */
    public function cetak(Request $request)
    {
        $rombels = Rombel::query()->ordered()->get();
        $academicYear = $this->resolveAcademicYear($request, $rombels);
        $semester = $this->resolveSemester($request);
        $rombelId = $this->resolveRombelId($request, $rombels);

        $groups = $this->buildGroups($rombels, $academicYear, $semester, $rombelId);

        $filename = Str::slug('leger-akademik-'.$academicYear.'-s'.$semester.($rombelId ? '-rombel-'.$rombelId : ''));

        return Pdf::loadView('rapot-akademik.pdf-leger', [
            'groups' => $groups,
            'academicYear' => $academicYear,
            'semesterLabel' => $semester === 1 ? 'GANJIL' : 'GENAP',
            'tanggal' => PrintDate::format($request),
        ])
            ->setPaper([0, 0, 935.43, 595.28], 'landscape') // F4 landscape
            ->stream($filename.'.pdf');
    }

    /**
     * Susun data leger per rombel.
     *
     * @param  Collection<int, Rombel>  $rombels
     * @return Collection<int, array<string, mixed>>
     */
    private function buildGroups(Collection $rombels, string $academicYear, int $semester, ?int $rombelId): Collection
    {
        $list = $rombelId !== null
            ? $rombels->where('id', $rombelId)->values()
            : $rombels->filter(fn (Rombel $r) => $r->academic_year === $academicYear)->values();

        $principal = User::query()->where('role', 'kepala_kuttab')->first();

        return $list
            ->map(function (Rombel $rombel) use ($academicYear, $semester, $principal): array {
                $cards = ReportCard::query()
                    ->where('rombel_id', $rombel->id)
                    ->where('academic_year', $academicYear)
                    ->where('semester', $semester)
                    ->where('type', 'semester')
                    ->with('grades.subject')
                    ->get()
                    ->keyBy('student_id');

                $scoreSheets = ScoreSheet::query()
                    ->where('rombel_id', $rombel->id)
                    ->where('academic_year', $academicYear)
                    ->where('semester', $semester)
                    ->with(['subject', 'rows'])
                    ->get();

                $students = Student::query()
                    ->whereHas('rombels', fn ($q) => $q->where('rombels.id', $rombel->id))
                    ->with('rombels')
                    ->get();

                $levelIndex = $this->levelIndex($rombel);
                $columns = $this->buildColumns($levelIndex);

                $rows = collect($students)
                    ->sortBy(fn (Student $s) => $this->rollNumber($s, $rombel->id) ?? PHP_INT_MAX)
                    ->values()
                    ->map(function (Student $student) use ($cards, $columns, $rombel, $scoreSheets): array {
                        $card = $cards->get($student->id);
                        $midRows = $card?->midRows() ?? [];
                        $flat = [];
                        foreach ($midRows as $rowsInCat) {
                            foreach ($rowsInCat as $row) {
                                $flat[] = $row;
                            }
                        }

                        $scores = [];
                        foreach ($columns as $i => $col) {
                            $label = $this->normalizeSubject($col['label']);
                            $sheet = $scoreSheets->first(fn (ScoreSheet $s): bool =>
                                $this->normalizeSubject($s->subject?->name) === $label
                                || str_contains($this->normalizeSubject($s->subject?->name), $label)
                                || str_contains($label, $this->normalizeSubject($s->subject?->name))
                            );
                            $sheetRow = $sheet?->rows->firstWhere('student_id', $student->id);
                            $scores[] = $sheetRow?->report_score ?? (isset($flat[$i]) ? $flat[$i]['grade']?->score : null);
                        }

                        $filled = collect($scores)->filter(fn ($s) => $s !== null);

                        return [
                            'student' => $student,
                            'roll' => $this->rollNumber($student, $rombel->id),
                            'scores' => $scores,
                            'total' => $filled->isNotEmpty() ? round((float) $filled->sum(), 2) : null,
                            'avg' => $filled->isNotEmpty() ? round((float) $filled->avg(), 2) : null,
                            'sick' => (int) ($card?->sick_days ?? 0),
                            'permit' => (int) ($card?->permit_days ?? 0),
                            'absent' => (int) ($card?->absent_days ?? 0),
                        ];
                    });

                // Peringkat berdasarkan rata-rata (nilai tertinggi = 1).
                $ranked = $rows->filter(fn ($r) => $r['avg'] !== null)
                    ->sortByDesc(fn ($r) => $r['avg'])->values();
                $rows = $rows->transform(function (array $r) use ($ranked): array {
                    $pos = $ranked->search(fn ($x) => $x['student']->id === $r['student']->id);
                    $r['rank'] = $pos !== false ? $pos + 1 : null;

                    return $r;
                });

                // Statistik per kolom: rata-rata / terendah / tertinggi kelas.
                $totals = $rows->pluck('total')->filter();
                $avgs = $rows->pluck('avg')->filter();
                $stats = collect($columns)
                    ->values()
                    ->map(function ($col, $idx) use ($rows, $totals, $avgs): array {
                        $vals = $rows->map(fn ($r) => $r['scores'][$idx])->filter(fn ($s) => $s !== null);

                        return [
                            'avg' => $vals->isEmpty() ? null : round((float) $vals->avg(), 2),
                            'min' => $vals->isEmpty() ? null : round(min($vals->all()), 2),
                            'max' => $vals->isEmpty() ? null : round(max($vals->all()), 2),
                            'total_avg' => $totals->isEmpty() ? null : round((float) $totals->avg(), 2),
                            'total_min' => $totals->isEmpty() ? null : round(min($totals->all()), 2),
                            'total_max' => $totals->isEmpty() ? null : round(max($totals->all()), 2),
                            'avg_avg' => $avgs->isEmpty() ? null : round((float) $avgs->avg(), 2),
                            'avg_min' => $avgs->isEmpty() ? null : round(min($avgs->all()), 2),
                            'avg_max' => $avgs->isEmpty() ? null : round(max($avgs->all()), 2),
                        ];
                    });

                return [
                    'rombel' => $rombel,
                    'levelIndex' => $levelIndex,
                    'columns' => $columns,
                    'rows' => $rows,
                    'stats' => $stats,
                    'wali' => $rombel->homeroomTeacher,
                    'principal' => $principal,
                ];
            })
            ->filter(fn (array $g) => $g['rows']->isNotEmpty())
            ->values();
    }

    /**
     * Kolom leger mengikuti layout rapot MID per tingkat.
     *
     * @return array<int, array{category: string, label: string}>
     */
    private function buildColumns(?int $levelIndex): array
    {
        $murofaqot = ReportCard::MID_MUROFAQOT[$levelIndex !== null && $levelIndex > 0 ? 'kelas' : 'tamhidi'];
        $layout = array_merge(ReportCard::MID_LAYOUT, ['Murofaqot' => $murofaqot]);

        $columns = [];
        foreach ($layout as $category => $subjects) {
            foreach ($subjects as $names) {
                $columns[] = ['category' => $category, 'label' => $names[0]];
            }
        }

        return $columns;
    }

    private function normalizeSubject(?string $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower((string) $value)) ?? '';
    }

    private function levelIndex(Rombel $rombel): ?int
    {
        foreach (Rombel::LEVELS as $index => $name) {
            if ($rombel->level === $name) {
                return $index;
            }
        }

        return null;
    }

    private function rollNumber(Student $student, int $rombelId): ?int
    {
        return $student->rombels
            ->firstWhere('id', $rombelId)?->pivot?->roll_number;
    }

    private function resolveAcademicYear(Request $request, Collection $rombels): string
    {
        $available = $rombels->pluck('academic_year')->filter()->unique()->sortDesc()->values();
        $year = trim((string) $request->query('tahun_ajaran', ''));

        return $year !== '' ? $year : ($available->first() ?? now()->year.'/'.(now()->year + 1));
    }

    private function resolveSemester(Request $request): int
    {
        return in_array((int) $request->query('semester'), [1, 2], true) ? (int) $request->query('semester') : 1;
    }

    private function resolveRombelId(Request $request, Collection $rombels): ?int
    {
        $id = (int) $request->query('rombel', 0);

        return $id > 0 && $rombels->contains('id', $id) ? $id : null;
    }
}
