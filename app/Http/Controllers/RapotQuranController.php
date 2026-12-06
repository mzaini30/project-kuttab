<?php

namespace App\Http\Controllers;

use App\Models\QuranClass;
use App\Models\Student;
use App\Models\TahfidzDetail;
use App\Models\TahfidzReport;
use App\Models\TahsinAssessment;
use App\Models\TahsinReport;
use App\Models\User;
use App\Services\AccessControl;
use App\Support\QuranJuziyah;
use App\Support\QuranPredikat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class RapotQuranController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $allowedStudentIds = $this->allowedStudentIds($user);

        $academicYears = $this->availableAcademicYears($allowedStudentIds);
        $academicYear = trim((string) $request->query('tahun_ajaran', ''));
        if ($academicYear === '') {
            $academicYear = $academicYears->first() ?? $this->defaultAcademicYear();
        }

        $semester = in_array((int) $request->query('semester'), [1, 2], true)
            ? (int) $request->query('semester')
            : (now()->month >= 7 ? 1 : 2);
        $search = trim((string) $request->query('q', ''));
        $selectedTeacher = trim((string) $request->query('guru', ''));
        $requestedMode = trim((string) $request->query('mode', 'leger'));
        $mode = array_key_exists($requestedMode, QuranJuziyah::MODES) ? $requestedMode : 'leger';
        $selectedJuz = max(1, min(28, (int) $request->query('juz', 1)));
        $activeJuzNumber = $mode === 'leger' ? null : QuranJuziyah::juzNumber($mode, $selectedJuz);
        $juziyahItems = QuranJuziyah::itemsForMode($mode);

        $groups = $this->buildTeacherGroups(
            $allowedStudentIds,
            $academicYear,
            $semester,
            $search,
            $activeJuzNumber,
        );

        $activeGroup = ($selectedTeacher !== '' && $groups->has($selectedTeacher))
            ? $groups->get($selectedTeacher)
            : $groups->first();

        $panelUrl = match (true) {
            $user->isSuperAdmin(), $user->roleModel()?->panel === 'admin' => url('/admin'),
            $user->isTutor(), $user->roleModel()?->panel === 'guru' => url('/guru'),
            default => url('/'),
        };

        return view('rapot-quran.index', [
            'groups' => $groups->values(),
            'activeGroup' => $activeGroup,
            'totalStudents' => $groups->sum(fn (array $g): int => $g['rows']->count()),
            'academicYears' => $academicYears,
            'modes' => QuranJuziyah::MODES,
            'mode' => $mode,
            'selectedJuz' => $selectedJuz,
            'activeJuzNumber' => $activeJuzNumber,
            'juziyahItems' => $juziyahItems,
            'surahSuggestions' => QuranJuziyah::ALL_SURAHS,
            'statusOptions' => TahfidzReport::STATUSES,
            'predikatLegend' => QuranPredikat::legend(),
            'filters' => [
                'tahun_ajaran' => $academicYear,
                'semester' => $semester,
                'q' => $search,
            ],
            'panelUrl' => $panelUrl,
        ]);
    }

    /**
     * Simpan isian Leger Rapot Qur'an: Adab, Tahsin, Tahfidz, dan Surah Setoran 1–10.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $allowedStudentIds = $this->allowedStudentIds($user);

        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'integer', Rule::in([1, 2])],
            'guru' => ['nullable', 'string', 'max:32'],
            'q' => ['nullable', 'string', 'max:100'],
            'nilai' => ['nullable', 'array'],
            'nilai.*.adab_note' => ['nullable', 'string', 'max:1500'],
            'nilai.*.tahsin_target' => ['nullable', 'string', 'max:255'],
            'nilai.*.tahsin_achievement' => ['nullable', 'string', 'max:255'],
            'nilai.*.tahsin_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'nilai.*.tahsin_note' => ['nullable', 'string', 'max:1500'],
            'nilai.*.tahfidz_target' => ['nullable', 'string', 'max:255'],
            'nilai.*.tahfidz_achievement' => ['nullable', 'string', 'max:255'],
            'nilai.*.tahfidz_status' => ['nullable', Rule::in(array_keys(TahfidzReport::STATUSES))],
            'nilai.*.tahfidz_note' => ['nullable', 'string', 'max:1500'],
            'nilai.*.surahs' => ['nullable', 'array'],
            'nilai.*.surahs.*.surah' => ['nullable', 'string', 'max:120'],
            'nilai.*.surahs.*.score' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $academicYear = trim($validated['tahun_ajaran']);
        $semester = (int) $validated['semester'];
        $guruKey = trim((string) ($validated['guru'] ?? ''));
        $teacherId = ctype_digit($guruKey) ? (int) $guruKey : null;
        $rows = $validated['nilai'] ?? [];

        $existingStudentIds = Student::query()
            ->whereIn('id', array_map('intval', array_keys($rows)))
            ->when($allowedStudentIds !== null, fn (Builder $q) => $q->whereIn('id', $allowedStudentIds))
            ->pluck('id')
            ->all();

        $saved = 0;

        DB::transaction(function () use ($rows, $existingStudentIds, $academicYear, $semester, $teacherId, $user, &$saved): void {
            foreach ($rows as $studentId => $input) {
                $studentId = (int) $studentId;
                if (! in_array($studentId, $existingStudentIds, true)) {
                    continue;
                }

                $changed = false;

                // --- Adab & Tahsin (disimpan di tahsin_reports + tahsin_assessments) ---
                $adabNote = $this->cleanText($input['adab_note'] ?? null);
                $tahsinTarget = $this->cleanText($input['tahsin_target'] ?? null);
                $tahsinAchievement = $this->cleanText($input['tahsin_achievement'] ?? null);
                $tahsinScore = $this->cleanInt($input['tahsin_score'] ?? null);
                $tahsinNote = $this->cleanText($input['tahsin_note'] ?? null);

                $tahsinReport = TahsinReport::firstOrNew([
                    'student_id' => $studentId,
                    'semester' => $semester,
                    'academic_year' => $academicYear,
                ]);

                $hasTahsinOrAdab = $adabNote !== null
                    || $tahsinTarget !== null
                    || $tahsinAchievement !== null
                    || $tahsinScore !== null
                    || $tahsinNote !== null;

                if ($tahsinReport->exists || $hasTahsinOrAdab) {
                    if (! $tahsinReport->exists) {
                        $tahsinReport->created_by = $user->id;
                    }
                    if ($teacherId !== null && $tahsinReport->quran_teacher_id === null) {
                        $tahsinReport->quran_teacher_id = $teacherId;
                    }
                    $tahsinReport->level = $tahsinAchievement;
                    $tahsinReport->note = $tahsinNote;
                    $tahsinReport->save();

                    $this->syncAdabAssessment($tahsinReport, $adabNote);
                    $this->syncTahsinAssessment($tahsinReport, $tahsinTarget, $tahsinAchievement, $tahsinScore, $tahsinNote);
                    $changed = true;
                }

                // --- Tahfidz + Surah Setoran 1–10 ---
                $target = $this->cleanText($input['tahfidz_target'] ?? null);
                $achievement = $this->cleanText($input['tahfidz_achievement'] ?? null);
                $status = $this->cleanText($input['tahfidz_status'] ?? null);
                $tahfidzNote = $this->cleanText($input['tahfidz_note'] ?? null);

                $surahEntries = [];
                foreach (array_slice((array) ($input['surahs'] ?? []), 0, 10) as $entry) {
                    $surahName = $this->cleanText($entry['surah'] ?? null);
                    $surahScore = $this->cleanInt($entry['score'] ?? null);
                    if ($surahName !== null) {
                        $surahEntries[] = ['surah' => $surahName, 'score' => $surahScore];
                    }
                }

                $tahfidzReport = TahfidzReport::firstOrNew([
                    'student_id' => $studentId,
                    'semester' => $semester,
                    'academic_year' => $academicYear,
                ]);

                $hasTahfidz = $target !== null
                    || $achievement !== null
                    || $status !== null
                    || $tahfidzNote !== null
                    || $surahEntries !== [];

                if ($tahfidzReport->exists || $hasTahfidz) {
                    if (! $tahfidzReport->exists) {
                        $tahfidzReport->created_by = $user->id;
                    }
                    if ($teacherId !== null && $tahfidzReport->examiner_id === null) {
                        $tahfidzReport->examiner_id = $teacherId;
                    }
                    $tahfidzReport->target = $target;
                    $tahfidzReport->achievement = $achievement;
                    $tahfidzReport->status = $status;
                    $tahfidzReport->note = $tahfidzNote;
                    $tahfidzReport->save();

                    // Hanya ganti rincian setoran rapot utama (juz IS NULL) agar Juziyah utuh.
                    TahfidzDetail::query()
                        ->where('tahfidz_report_id', $tahfidzReport->id)
                        ->whereNull('juz')
                        ->delete();

                    foreach ($surahEntries as $idx => $entry) {
                        TahfidzDetail::create([
                            'tahfidz_report_id' => $tahfidzReport->id,
                            'surah' => $entry['surah'],
                            'juz' => null,
                            'score' => $entry['score'],
                            'predikat' => QuranPredikat::labelFor($entry['score']),
                            'sort_order' => $idx + 1,
                        ]);
                    }
                    $changed = true;
                }

                if ($changed) {
                    $saved++;
                }
            }
        });

        $message = "Leger Rapot Qur'an {$saved} santri tersimpan.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved' => $saved,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('rapot-quran.index', array_filter([
                'tahun_ajaran' => $academicYear,
                'semester' => $semester,
                'guru' => $guruKey,
                'mode' => 'leger',
                'q' => trim((string) ($validated['q'] ?? '')),
            ], fn ($v) => $v !== ''))
            ->with('status', $message);
    }

    /**
     * Simpan isian Form Juziyah (Juz 30, Juz 29, atau Juz 1–28 per halaman).
     */
    public function storeJuziyah(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $allowedStudentIds = $this->allowedStudentIds($user);

        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'integer', Rule::in([1, 2])],
            'mode' => ['required', Rule::in(['juz30', 'juz29', 'juz_halaman'])],
            'juz' => ['nullable', 'integer', 'min:1', 'max:28'],
            'guru' => ['nullable', 'string', 'max:32'],
            'q' => ['nullable', 'string', 'max:100'],
            'juziyah' => ['nullable', 'array'],
            'juziyah.*' => ['nullable', 'array'],
            'juziyah.*.*' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $academicYear = trim($validated['tahun_ajaran']);
        $semester = (int) $validated['semester'];
        $mode = $validated['mode'];
        $selectedJuz = max(1, min(28, (int) ($validated['juz'] ?? 1)));
        $juzNumber = QuranJuziyah::juzNumber($mode, $selectedJuz);
        $items = QuranJuziyah::itemsForMode($mode);
        $guruKey = trim((string) ($validated['guru'] ?? ''));
        $teacherId = ctype_digit($guruKey) ? (int) $guruKey : null;
        $matrix = $validated['juziyah'] ?? [];

        $existingStudentIds = Student::query()
            ->whereIn('id', array_map('intval', array_keys($matrix)))
            ->when($allowedStudentIds !== null, fn (Builder $q) => $q->whereIn('id', $allowedStudentIds))
            ->pluck('id')
            ->all();

        $saved = 0;

        DB::transaction(function () use ($matrix, $existingStudentIds, $items, $juzNumber, $academicYear, $semester, $teacherId, $user, &$saved): void {
            foreach ($matrix as $studentId => $scoresByIndex) {
                $studentId = (int) $studentId;
                if (! in_array($studentId, $existingStudentIds, true)) {
                    continue;
                }

                $filledItems = [];
                foreach ($items as $idx => $itemName) {
                    $score = $this->cleanInt($scoresByIndex[$idx] ?? null);
                    if ($score !== null) {
                        $filledItems[] = [
                            'surah' => $itemName,
                            'score' => $score,
                            'sort_order' => $idx + 1,
                        ];
                    }
                }

                $tahfidzReport = TahfidzReport::firstOrNew([
                    'student_id' => $studentId,
                    'semester' => $semester,
                    'academic_year' => $academicYear,
                ]);

                if (! $tahfidzReport->exists && $filledItems === []) {
                    continue;
                }

                if (! $tahfidzReport->exists) {
                    $tahfidzReport->created_by = $user->id;
                }
                if ($teacherId !== null && $tahfidzReport->examiner_id === null) {
                    $tahfidzReport->examiner_id = $teacherId;
                }
                if ($filledItems !== [] && blank($tahfidzReport->juziyah)) {
                    $tahfidzReport->juziyah = "Juz {$juzNumber}";
                }
                $tahfidzReport->save();

                TahfidzDetail::query()
                    ->where('tahfidz_report_id', $tahfidzReport->id)
                    ->where('juz', $juzNumber)
                    ->delete();

                foreach ($filledItems as $entry) {
                    TahfidzDetail::create([
                        'tahfidz_report_id' => $tahfidzReport->id,
                        'surah' => $entry['surah'],
                        'juz' => $juzNumber,
                        'score' => $entry['score'],
                        'predikat' => QuranPredikat::labelFor($entry['score']),
                        'sort_order' => $entry['sort_order'],
                    ]);
                }

                $saved++;
            }
        });

        $message = "Nilai Juziyah Juz {$juzNumber} ({$saved} santri) tersimpan.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved' => $saved,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('rapot-quran.index', array_filter([
                'tahun_ajaran' => $academicYear,
                'semester' => $semester,
                'guru' => $guruKey,
                'mode' => $mode,
                'juz' => $mode === 'juz_halaman' ? $selectedJuz : '',
                'q' => trim((string) ($validated['q'] ?? '')),
            ], fn ($v) => $v !== ''))
            ->with('status', $message);
    }

    /**
     * Cetak Laporan Hasil Belajar Kelas Qur'an per santri:
     * - jenis=rapot (default): Rapot Qur'an Utama (Adab + Tahsin + Tahfidz + Surah 1–10)
     * - jenis=lengkap: Rapot Qur'an Utama + seluruh Lampiran Juziyah santri dalam 1 PDF
     */
    public function cetak(Request $request, Student $student): Response
    {
        $this->authorizeStudent($request->user(), $student->id);

        $academicYear = trim((string) $request->query('tahun_ajaran', $this->defaultAcademicYear()));
        $semester = in_array((int) $request->query('semester'), [1, 2], true) ? (int) $request->query('semester') : 1;
        $jenis = (string) $request->query('jenis', 'rapot') === 'lengkap' ? 'lengkap' : 'rapot';

        $sheets = $this->buildStudentSheets($student, $academicYear, $semester, $jenis, null);
        $prefix = $jenis === 'lengkap' ? 'rapot-quran-lengkap' : 'rapot-quran';

        return Pdf::loadView('rapot-quran.pdf-bundle', ['sheets' => $sheets])
            ->setPaper('a4', 'portrait')
            ->stream(Str::slug("{$prefix}-{$student->name}-{$academicYear}-s{$semester}").'.pdf');
    }

    /**
     * Cetak Lampiran Laporan Hasil Belajar Kelas Qur'an per santri (per Juz atau semua Juz).
     */
    public function lampiran(Request $request, Student $student): Response
    {
        $this->authorizeStudent($request->user(), $student->id);

        $academicYear = trim((string) $request->query('tahun_ajaran', $this->defaultAcademicYear()));
        $semester = in_array((int) $request->query('semester'), [1, 2], true) ? (int) $request->query('semester') : 1;
        $juz = $request->query('juz') !== null && $request->query('juz') !== ''
            ? max(1, min(30, (int) $request->query('juz')))
            : null;

        $sheets = $this->buildStudentSheets($student, $academicYear, $semester, 'lampiran', $juz);
        $juzSlug = $juz !== null ? "juz-{$juz}" : 'semua-lampiran';

        return Pdf::loadView('rapot-quran.pdf-bundle', ['sheets' => $sheets])
            ->setPaper('a4', 'portrait')
            ->stream(Str::slug("lampiran-quran-{$juzSlug}-{$student->name}-{$academicYear}-s{$semester}").'.pdf');
    }

    /** Jumlah santri per potongan PDF agar memori server tetap rendah saat cetak massal. */
    public const PRINT_CHUNK_SIZE = 8;

    /** Jumlah kelompok guru per potongan PDF untuk cetak Leger landscape. */
    public const LEGER_CHUNK_SIZE = 2;

    /**
     * Cetak massal per Guru Qur'an atau lintas semua guru:
     * - jenis=rapot    : semua Rapot Qur'an Utama (1 santri = 1 halaman)
     * - jenis=lampiran : semua Lampiran Juziyah (opsional filter ?juz=30|29|1..28)
     * - jenis=lengkap  : Rapot Utama + semua Lampiran tiap santri
     * - jenis=leger    : Rekap tabel Leger landscape per Guru Qur'an
     *
     * Bila jumlah data melebihi 1 potongan dan parameter `?part` tidak diberikan,
     * kembalikan halaman pemroses bertahap (partial) yang mengambil tiap potongan
     * satu per satu lalu menggabungkannya menjadi satu berkas PDF siap unduh.
     */
    public function cetakSemua(Request $request): Response|View
    {
        $user = $request->user();
        $allowedStudentIds = $this->allowedStudentIds($user);

        $academicYear = trim((string) $request->query('tahun_ajaran', $this->defaultAcademicYear()));
        $semester = in_array((int) $request->query('semester'), [1, 2], true) ? (int) $request->query('semester') : 1;
        $search = trim((string) $request->query('q', ''));
        $guruKey = trim((string) $request->query('guru', ''));
        $jenis = in_array((string) $request->query('jenis', 'rapot'), ['rapot', 'lampiran', 'lengkap', 'leger'], true)
            ? (string) $request->query('jenis', 'rapot')
            : 'rapot';
        $juz = $request->query('juz') !== null && $request->query('juz') !== ''
            ? max(1, min(30, (int) $request->query('juz')))
            : null;

        $groups = $this->buildTeacherGroups($allowedStudentIds, $academicYear, $semester, $search, $juz);
        if ($guruKey !== '' && $guruKey !== 'all') {
            $groups = $groups->has($guruKey) ? collect([$guruKey => $groups->get($guruKey)]) : collect();
        }
        $groupList = $groups->values();

        $scopeLabel = $guruKey !== '' && $guruKey !== 'all'
            ? ($groupList->first()['teacher_name'] ?? 'Guru')
            : 'Semua Guru';
        $scopeSlug = Str::slug($scopeLabel);
        $juzPart = $jenis === 'lampiran' && $juz !== null ? "-juz-{$juz}" : '';
        $filename = $jenis === 'leger'
            ? Str::slug("leger-quran-{$scopeSlug}-{$academicYear}-s{$semester}").'.pdf'
            : Str::slug("cetak-quran-{$jenis}{$juzPart}-{$scopeSlug}-{$academicYear}-s{$semester}").'.pdf';

        $isPartialRequest = $request->filled('part');
        $part = max(1, (int) $request->query('part', 1));

        if ($jenis === 'leger') {
            $perPart = self::LEGER_CHUNK_SIZE;
            $totalItems = $groupList->count();
            $totalParts = max(1, (int) ceil($totalItems / $perPart));

            if (! $isPartialRequest && $totalParts > 1) {
                return $this->renderProgressView($request, $filename, $jenis, $juz, $scopeLabel, $academicYear, $semester, $totalItems, 'kelompok guru', $totalParts);
            }

            $chunkGroups = $groupList->slice(($part - 1) * $perPart, $perPart)->values();

            return Pdf::loadView('rapot-quran.pdf-leger', [
                'groups' => $chunkGroups,
                'academicYear' => $academicYear,
                'semesterLabel' => $semester === 1 ? 'GANJIL' : 'GENAP',
                'statusOptions' => TahfidzReport::STATUSES,
            ])
                ->setPaper('a4', 'landscape')
                ->stream($filename);
        }

        $allStudents = $groupList
            ->flatMap(fn (array $group): Collection => $group['rows']->pluck('student'))
            ->values();

        $perPart = self::PRINT_CHUNK_SIZE;
        $totalItems = $allStudents->count();
        $totalParts = max(1, (int) ceil($totalItems / $perPart));

        if (! $isPartialRequest && $totalParts > 1) {
            return $this->renderProgressView($request, $filename, $jenis, $juz, $scopeLabel, $academicYear, $semester, $totalItems, 'santri', $totalParts);
        }

        $chunkStudents = $allStudents->slice(($part - 1) * $perPart, $perPart)->values();
        $sheets = $this->buildStudentsSheets(
            $chunkStudents,
            $academicYear,
            $semester,
            $jenis,
            $juz,
            skipEmptyLampiran: true,
        );

        if ($isPartialRequest && $sheets === []) {
            return response('', Response::HTTP_NO_CONTENT);
        }

        return Pdf::loadView('rapot-quran.pdf-bundle', ['sheets' => $sheets])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    private function renderProgressView(
        Request $request,
        string $filename,
        string $jenis,
        ?int $juz,
        string $scopeLabel,
        string $academicYear,
        int $semester,
        int $totalItems,
        string $unitLabel,
        int $totalParts,
    ): View {
        $jenisLabels = [
            'rapot' => "Rapot Qur'an Utama",
            'lampiran' => $juz ? "Lampiran Juziyah Juz {$juz}" : 'Semua Lampiran Juziyah',
            'lengkap' => "Rapot Qur'an Lengkap (Rapot + Lampiran)",
            'leger' => "Leger Rekap Kelas Qur'an (Landscape)",
        ];

        $baseParams = array_filter([
            'tahun_ajaran' => $academicYear,
            'semester' => $semester,
            'guru' => $request->query('guru', 'all'),
            'jenis' => $jenis,
            'juz' => $juz,
            'q' => trim((string) $request->query('q', '')),
        ], fn ($v) => $v !== '' && $v !== null);

        $partUrls = [];
        for ($i = 1; $i <= $totalParts; $i++) {
            $partUrls[] = route('rapot-quran.cetak-semua', array_merge($baseParams, ['part' => $i]));
        }

        return view('rapot-quran.cetak-progress', [
            'title' => $jenisLabels[$jenis] ?? "Rapot Qur'an",
            'scopeLabel' => $scopeLabel,
            'academicYear' => $academicYear,
            'semesterLabel' => $semester === 1 ? 'Ganjil' : 'Genap',
            'totalItems' => $totalItems,
            'unitLabel' => $unitLabel,
            'totalParts' => $totalParts,
            'partUrls' => $partUrls,
            'filename' => $filename,
            'backUrl' => route('rapot-quran.index', array_filter([
                'tahun_ajaran' => $academicYear,
                'semester' => $semester,
                'guru' => $request->query('guru') !== 'all' ? $request->query('guru') : null,
            ], fn ($v) => $v !== '' && $v !== null)),
        ]);
    }

    /**
     * Susun daftar lembar cetak (rapot / lampiran / lengkap) untuk satu santri.
     *
     * @return list<array<string, mixed>>
     */
    private function buildStudentSheets(
        Student $student,
        string $academicYear,
        int $semester,
        string $jenis,
        ?int $juz,
        bool $skipEmptyLampiran = false,
    ): array {
        return $this->buildStudentsSheets(collect([$student]), $academicYear, $semester, $jenis, $juz, $skipEmptyLampiran);
    }

    /**
     * Susun lembar cetak untuk sekumpulan santri sekaligus (tanpa N+1 query).
     *
     * @param  Collection<int, Student>  $students
     * @return list<array<string, mixed>>
     */
    private function buildStudentsSheets(
        Collection $students,
        string $academicYear,
        int $semester,
        string $jenis,
        ?int $juz,
        bool $skipEmptyLampiran = false,
    ): array {
        if ($students->isEmpty()) {
            return [];
        }

        $studentIds = $students->pluck('id')->all();

        $tahsinByStudent = TahsinReport::query()
            ->whereIn('student_id', $studentIds)
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->with(['assessments', 'coordinator', 'teacher', 'creator'])
            ->get()
            ->keyBy('student_id');

        $tahfidzByStudent = TahfidzReport::query()
            ->whereIn('student_id', $studentIds)
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->with(['details', 'coordinator', 'examiner', 'creator'])
            ->get()
            ->keyBy('student_id');

        EloquentCollection::make($students->all())->loadMissing(['quranClasses.teacher', 'rombels']);

        $semesterLabel = $semester === 1 ? 'GANJIL' : 'GENAP';
        $sheets = [];

        foreach ($students as $student) {
            $tahsin = $tahsinByStudent->get($student->id);
            $tahfidz = $tahfidzByStudent->get($student->id);
            [$teacher] = $this->resolveTeacherForStudent($student, $tahsin, $tahfidz, null, $academicYear);
            $coordinator = $tahsin?->coordinator ?? $tahfidz?->coordinator;
            $kuttabLabel = $this->resolveKuttabLabel($student, $academicYear);
            $coordinatorNitp = $this->formatNitp($coordinator?->nip);
            $teacherNitp = $this->formatNitp($teacher?->nip);

            if ($jenis === 'rapot' || $jenis === 'lengkap') {
                $mainSurahs = $tahfidz?->details->whereNull('juz')->values() ?? collect();
                if ($mainSurahs->isEmpty() && $tahfidz) {
                    $mainSurahs = $tahfidz->details->take(10)->values();
                }

                $adabAspect = $tahsin?->assessments->firstWhere('aspect', 'Adab');
                $tahsinAspect = $tahsin?->assessments->firstWhere('aspect', 'Tahsin');

                $sheets[] = [
                    'type' => 'rapot',
                    'student' => $student,
                    'kuttabLabel' => $kuttabLabel,
                    'academicYear' => $academicYear,
                    'semesterLabel' => $semesterLabel,
                    'adabNote' => $adabAspect?->note,
                    'tahsinTarget' => $tahsinAspect?->target,
                    'tahsinAchievement' => $tahsinAspect?->achievement ?? $tahsin?->level,
                    'tahsinScore' => $tahsinAspect?->score,
                    'tahsinPredikat' => $tahsinAspect?->predikat_label,
                    'tahsinNote' => $tahsinAspect?->note ?? $tahsin?->note,
                    'tahfidz' => $tahfidz,
                    'surahs' => $mainSurahs,
                    'coordinator' => $coordinator,
                    'coordinatorNitp' => $coordinatorNitp,
                    'teacher' => $teacher,
                    'teacherNitp' => $teacherNitp,
                ];
            }

            if ($jenis === 'lampiran' || $jenis === 'lengkap') {
                if ($juz !== null) {
                    $details = $tahfidz?->details->where('juz', $juz)->values() ?? collect();
                    if (! $skipEmptyLampiran || $details->isNotEmpty()) {
                        $sheets[] = [
                            'type' => 'lampiran',
                            'student' => $student,
                            'kuttabLabel' => $kuttabLabel,
                            'academicYear' => $academicYear,
                            'semesterLabel' => $semesterLabel,
                            'juz' => $juz,
                            'details' => $details,
                            'teacher' => $teacher,
                            'teacherNitp' => $teacherNitp,
                        ];
                    }
                } else {
                    $groupedByJuz = $tahfidz
                        ? $tahfidz->details->whereNotNull('juz')->groupBy('juz')->sortKeysDesc()
                        : collect();

                    if ($groupedByJuz->isNotEmpty()) {
                        foreach ($groupedByJuz as $juzKey => $details) {
                            $sheets[] = [
                                'type' => 'lampiran',
                                'student' => $student,
                                'kuttabLabel' => $kuttabLabel,
                                'academicYear' => $academicYear,
                                'semesterLabel' => $semesterLabel,
                                'juz' => (int) $juzKey,
                                'details' => $details->values(),
                                'teacher' => $teacher,
                                'teacherNitp' => $teacherNitp,
                            ];
                        }
                    } elseif (! $skipEmptyLampiran && $jenis === 'lampiran') {
                        $sheets[] = [
                            'type' => 'lampiran',
                            'student' => $student,
                            'kuttabLabel' => $kuttabLabel,
                            'academicYear' => $academicYear,
                            'semesterLabel' => $semesterLabel,
                            'juz' => null,
                            'details' => $tahfidz?->details->values() ?? collect(),
                            'teacher' => $teacher,
                            'teacherNitp' => $teacherNitp,
                        ];
                    }
                }
            }
        }

        return $sheets;
    }

    private function authorizeStudent(User $user, int $studentId): void
    {
        $allowed = $this->allowedStudentIds($user);

        if ($allowed !== null && ! $allowed->contains($studentId)) {
            abort(Response::HTTP_FORBIDDEN, "Anda tidak memiliki akses ke nilai Qur'an santri ini.");
        }
    }

    /**
     * Batasi akses pengisian nilai: super admin / staf berizin rapot = semua santri,
     * guru = santri halaqah & binaan sendiri, peran lain (termasuk orang tua) ditolak.
     *
     * @return Collection<int, int>|null null = tanpa batasan
     */
    private function allowedStudentIds(User $user): ?Collection
    {
        $access = app(AccessControl::class);

        if (
            $user->isSuperAdmin()
            || $access->grantsAdminMenu('tahsin-reports', $user)
            || $access->grantsAdminMenu('tahfidz-reports', $user)
        ) {
            return null;
        }

        if ($user->isTutor()) {
            $halaqahStudentIds = Student::query()
                ->whereHas('quranClasses', fn (Builder $q) => $q->where('teacher_id', $user->id))
                ->pluck('id');

            return $user->taughtStudentIds()->merge($halaqahStudentIds)->unique()->values();
        }

        abort(Response::HTTP_FORBIDDEN, "Anda tidak memiliki akses untuk mengisi nilai Qur'an.");
    }

    /**
     * @param  Collection<int, int>|null  $allowedStudentIds
     * @return Collection<int, string>
     */
    private function availableAcademicYears(?Collection $allowedStudentIds): Collection
    {
        $scopeReports = static fn (Builder $q): Builder => $allowedStudentIds === null
            ? $q
            : $q->whereIn('student_id', $allowedStudentIds);

        return Collection::make([$this->defaultAcademicYear()])
            ->merge(QuranClass::query()->distinct()->pluck('academic_year'))
            ->merge($scopeReports(TahsinReport::query())->distinct()->pluck('academic_year'))
            ->merge($scopeReports(TahfidzReport::query())->distinct()->pluck('academic_year'))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();
    }

    private function defaultAcademicYear(): string
    {
        return now()->month >= 7
            ? now()->year.'/'.(now()->year + 1)
            : (now()->year - 1).'/'.now()->year;
    }

    /**
     * Susun sidebar Guru Qur'an berisi daftar santri + nilai Leger & Juziyah
     * untuk periode terpilih.
     *
     * @param  Collection<int, int>|null  $allowedStudentIds
     * @return Collection<string, array{
     *     key: string,
     *     teacher_id: ?int,
     *     teacher_name: string,
     *     halaqahs: Collection<int, string>,
     *     rows: Collection<int, array<string, mixed>>
     * }>
     */
    private function buildTeacherGroups(
        ?Collection $allowedStudentIds,
        string $academicYear,
        int $semester,
        string $search,
        ?int $activeJuzNumber,
    ): Collection {
        $scopeStudent = static fn (Builder $q): Builder => $allowedStudentIds === null
            ? $q
            : $q->whereIn('student_id', $allowedStudentIds);

        $filterSearch = static fn ($q) => $q->when(
            $search !== '',
            fn ($s) => $s->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nis', 'like', "%{$search}%"))
        );

        $tahsinByStudent = $scopeStudent(TahsinReport::query())
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->whereHas('student', $filterSearch)
            ->with(['student.quranClasses.teacher', 'teacher', 'creator', 'assessments'])
            ->get()
            ->keyBy('student_id');

        $tahfidzByStudent = $scopeStudent(TahfidzReport::query())
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->whereHas('student', $filterSearch)
            ->with(['student.quranClasses.teacher', 'examiner', 'creator', 'details'])
            ->get()
            ->keyBy('student_id');

        $halaqahClasses = QuranClass::query()
            ->where('academic_year', $academicYear)
            ->whereNotNull('teacher_id')
            ->with([
                'teacher',
                'students' => fn ($q) => $filterSearch($q)
                    ->when($allowedStudentIds !== null, fn (Builder $s) => $s->whereIn('students.id', $allowedStudentIds)),
            ])
            ->get();

        /** @var array<int, Student> $students */
        $students = [];
        /** @var array<int, array{0: ?User, 1: ?QuranClass}> $halaqahTeacherByStudent */
        $halaqahTeacherByStudent = [];

        foreach ($halaqahClasses as $qc) {
            foreach ($qc->students as $student) {
                $students[$student->id] = $student;
                $halaqahTeacherByStudent[$student->id] ??= [$qc->teacher, $qc];
            }
        }

        foreach ($tahsinByStudent as $studentId => $report) {
            if ($report->student) {
                $students[$studentId] ??= $report->student;
            }
        }

        foreach ($tahfidzByStudent as $studentId => $report) {
            if ($report->student) {
                $students[$studentId] ??= $report->student;
            }
        }

        EloquentCollection::make(array_values($students))->loadMissing('rombels');

        $buckets = [];

        foreach ($students as $studentId => $student) {
            $tahsin = $tahsinByStudent->get($studentId);
            $tahfidz = $tahfidzByStudent->get($studentId);

            [$teacher, $halaqah] = $this->resolveTeacherForStudent(
                $student,
                $tahsin,
                $tahfidz,
                $halaqahTeacherByStudent[$studentId] ?? null,
                $academicYear,
            );

            $key = $teacher ? (string) $teacher->id : 'unassigned';

            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'key' => $key,
                    'teacher_id' => $teacher?->id,
                    'teacher_name' => $teacher?->name ?? "Belum Ada Guru Qur'an",
                    'halaqahs' => collect(),
                    'rows' => collect(),
                ];
            }

            if ($halaqah) {
                $buckets[$key]['halaqahs']->push($halaqah->name);
            }

            $adabAspect = $tahsin?->assessments->firstWhere('aspect', 'Adab');
            $tahsinAspect = $tahsin?->assessments->firstWhere('aspect', 'Tahsin');

            $mainSurahs = $tahfidz?->details->whereNull('juz')->values() ?? collect();
            $surahSlots = [];
            for ($slot = 0; $slot < 10; $slot++) {
                $detail = $mainSurahs->get($slot);
                $surahSlots[$slot] = [
                    'surah' => $detail?->surah,
                    'score' => $detail?->score,
                    'predikat' => $detail?->predikat_label,
                ];
            }

            $juziyahScores = [];
            if ($activeJuzNumber !== null && $tahfidz) {
                foreach ($tahfidz->details->where('juz', $activeJuzNumber) as $detail) {
                    $juziyahScores[$detail->surah] = $detail->score;
                }
            }

            $buckets[$key]['rows']->push([
                'student' => $student,
                'kuttab_label' => $this->resolveKuttabLabel($student, $academicYear),
                'adab_note' => $adabAspect?->note,
                'tahsin_target' => $tahsinAspect?->target,
                'tahsin_achievement' => $tahsinAspect?->achievement ?? $tahsin?->level,
                'tahsin_score' => $tahsinAspect?->score,
                'tahsin_predikat' => $tahsinAspect?->predikat_label,
                'tahsin_note' => $tahsinAspect?->note ?? $tahsin?->note,
                'tahfidz_target' => $tahfidz?->target,
                'tahfidz_achievement' => $tahfidz?->achievement,
                'tahfidz_status' => $tahfidz?->status,
                'tahfidz_note' => $tahfidz?->note,
                'surahs' => $surahSlots,
                'surah_filled_count' => $mainSurahs->count(),
                'juziyah_scores' => $juziyahScores,
                'has_report' => $tahsin !== null || $tahfidz !== null,
            ]);
        }

        return collect($buckets)
            ->map(function (array $bucket): array {
                $bucket['halaqahs'] = $bucket['halaqahs']->unique()->sort()->values();
                $bucket['rows'] = $bucket['rows']->sortBy(fn (array $row): string => mb_strtolower($row['student']->name))->values();

                return $bucket;
            })
            ->sortBy(fn (array $bucket): array => [
                $bucket['teacher_id'] === null ? 1 : 0,
                mb_strtolower($bucket['teacher_name']),
            ]);
    }

    /**
     * @param  array{0: ?User, 1: ?QuranClass}|null  $halaqahMatch
     * @return array{0: ?User, 1: ?QuranClass}
     */
    private function resolveTeacherForStudent(
        Student $student,
        ?TahsinReport $tahsin,
        ?TahfidzReport $tahfidz,
        ?array $halaqahMatch,
        string $academicYear,
    ): array {
        $directTeacher = $tahsin?->teacher ?? $tahfidz?->examiner;
        if ($directTeacher) {
            $halaqah = $halaqahMatch && $halaqahMatch[0]?->id === $directTeacher->id ? $halaqahMatch[1] : null;

            return [$directTeacher, $halaqah];
        }

        if ($halaqahMatch && $halaqahMatch[0]) {
            return $halaqahMatch;
        }

        $fallbackClass = $student->relationLoaded('quranClasses')
            ? $student->quranClasses
                ->filter(fn (QuranClass $qc): bool => $qc->teacher !== null)
                ->sortBy(fn (QuranClass $qc): int => $qc->academic_year === $academicYear ? 0 : 1)
                ->first()
            : null;

        if ($fallbackClass?->teacher) {
            return [$fallbackClass->teacher, $fallbackClass];
        }

        foreach ([$tahsin?->creator, $tahfidz?->creator] as $creator) {
            if ($creator && $creator->isTutor()) {
                return [$creator, null];
            }
        }

        return [null, null];
    }

    private function syncAdabAssessment(TahsinReport $report, ?string $note): void
    {
        $existing = TahsinAssessment::query()
            ->where('tahsin_report_id', $report->id)
            ->where('aspect', 'Adab')
            ->first();

        if ($note === null) {
            if ($existing) {
                $existing->update(['note' => null]);
            }

            return;
        }

        TahsinAssessment::updateOrCreate(
            ['tahsin_report_id' => $report->id, 'aspect' => 'Adab'],
            ['note' => $note],
        );
    }

    private function syncTahsinAssessment(
        TahsinReport $report,
        ?string $target,
        ?string $achievement,
        ?int $score,
        ?string $note,
    ): void {
        $existing = TahsinAssessment::query()
            ->where('tahsin_report_id', $report->id)
            ->where('aspect', 'Tahsin')
            ->first();

        $allBlank = $target === null && $achievement === null && $score === null && $note === null;

        if ($allBlank) {
            if ($existing) {
                $existing->update([
                    'target' => null,
                    'achievement' => null,
                    'score' => null,
                    'predikat' => null,
                    'note' => null,
                ]);
            }

            return;
        }

        TahsinAssessment::updateOrCreate(
            ['tahsin_report_id' => $report->id, 'aspect' => 'Tahsin'],
            [
                'target' => $target,
                'achievement' => $achievement,
                'score' => $score,
                'predikat' => QuranPredikat::labelFor($score),
                'note' => $note,
            ],
        );
    }

    /**
     * Label Kuttab / Rombel santri: utamakan nama Rombel pada tahun ajaran terkait,
     * lalu rombel terbaru, lalu kolom `students.kuttab`.
     */
    private function resolveKuttabLabel(Student $student, string $academicYear): string
    {
        if ($student->relationLoaded('rombels') && $student->rombels->isNotEmpty()) {
            $rombel = $student->rombels->firstWhere('academic_year', $academicYear)
                ?? $student->rombels->sortByDesc('academic_year')->first();

            if ($rombel && filled($rombel->name)) {
                return $rombel->name;
            }
        }

        return filled($student->kuttab) ? $student->kuttab : '-';
    }

    /**
     * Format NITP untuk tanda tangan PDF tanpa menggandakan awalan "NITP.".
     */
    private function formatNitp(?string $nip): string
    {
        $clean = trim((string) preg_replace('/^NITP\.?\s*/i', '', (string) ($nip ?? '')));

        return $clean !== '' ? "NITP. {$clean}" : 'NITP. ...........................';
    }

    private function cleanText(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }

    private function cleanInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
