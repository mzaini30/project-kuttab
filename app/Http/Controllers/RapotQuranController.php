<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\QuranClass;
use App\Models\QuranCoordinator;
use App\Models\Role;
use App\Models\Student;
use App\Models\TahfidzDetail;
use App\Models\TahfidzReport;
use App\Models\TahsinAssessment;
use App\Models\TahsinReport;
use App\Models\User;
use App\Services\AccessControl;
use App\Support\PrintDate;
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
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RapotQuranController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $allowedStudentIds = $this->allowedStudentIds($user);
        $canManageAssignments = $this->canManageAssignments($user);

        $academicYears = $this->availableAcademicYears($allowedStudentIds);
        $academicYear = trim((string) $request->query('tahun_ajaran', ''));
        if ($academicYear === '') {
            $academicYear = $academicYears->first() ?? $this->defaultAcademicYear();
        }
        if (! $academicYears->contains($academicYear)) {
            $academicYears = $academicYears->push($academicYear)->unique()->sortDesc()->values();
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
        $juziyahItems = QuranJuziyah::itemsForMode($mode, $selectedJuz);

        $groups = $this->buildTeacherGroups(
            $allowedStudentIds,
            $academicYear,
            $semester,
            $search,
            $activeJuzNumber,
        );

        $activeGroup = ($selectedTeacher !== '' && $groups->has($selectedTeacher))
            ? $groups->get($selectedTeacher)
            : ($groups->has((string) $user->id) ? $groups->get((string) $user->id) : $groups->first());

        $activeRows = $activeGroup ? $activeGroup['rows'] : collect();
        $activePagination = null;

        if ($activeGroup !== null && $activeGroup['teacher_id'] === null) {
            $perPage = 25;
            $totalRows = $activeRows->count();
            $totalPages = max(1, (int) ceil($totalRows / $perPage));
            $currentPage = max(1, min($totalPages, (int) $request->query('page', 1)));
            $offset = ($currentPage - 1) * $perPage;
            $activeRows = $activeRows->slice($offset, $perPage)->values();

            if ($totalPages > 1) {
                $activePagination = [
                    'current_page' => $currentPage,
                    'total_pages' => $totalPages,
                    'per_page' => $perPage,
                    'total' => $totalRows,
                    'from' => $offset + 1,
                    'to' => min($offset + $perPage, $totalRows),
                    'offset' => $offset,
                    'pages' => $this->buildPaginationNumbers($currentPage, $totalPages),
                ];
            }
        }

        $assignmentData = $canManageAssignments
            ? $this->buildAssignmentModalData($academicYear, $semester, $search === '' ? $groups : null)
            : null;

        $openAssignmentModal = $canManageAssignments && (
            $request->boolean('kelola')
            || $request->session()->has('open_assignment_modal')
        );
        $initialManageTeacherId = $canManageAssignments
            ? trim((string) ($request->query('kelola_guru', old('teacher_id', ''))))
            : '';

        $panelUrl = match (true) {
            $user->isSuperAdmin(), $user->roleModel()?->panel === 'admin' => url('/admin'),
            $user->isTutor(), $user->roleModel()?->panel === 'guru' => url('/guru'),
            default => url('/'),
        };

        $examinerOptions = $mode === 'leger'
            ? collect()
            : $this->eligibleTeacherQuery()->get(['id', 'name']);

        $allTeachers = ($canManageAssignments
            || $user->isTutor()
            || $user->roleModel()?->panel === 'guru')
            ? $this->eligibleTeacherQuery()->get(['id', 'name'])->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->values()->all()
            : [];

        $currentCoordinator = QuranCoordinator::query()
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->first();

        return view('rapot-quran.index', [
            'groups' => $groups->values(),
            'activeGroup' => $activeGroup,
            'activeRows' => $activeRows,
            'activePagination' => $activePagination,
            'totalStudents' => $groups->sum(fn (array $g): int => $g['rows']->count()),
            'academicYears' => $academicYears,
            'modes' => QuranJuziyah::MODES,
            'mode' => $mode,
            'selectedJuz' => $selectedJuz,
            'activeJuzNumber' => $activeJuzNumber,
            'juziyahItems' => $juziyahItems,
            'examinerOptions' => $examinerOptions,
            'allTeachers' => $allTeachers,
            'currentCoordinatorId' => $currentCoordinator?->user_id,
            'surahSuggestions' => QuranJuziyah::ALL_SURAHS,
            'statusOptions' => TahfidzReport::STATUSES,
            'predikatLegend' => QuranPredikat::legend(),
            'filters' => [
                'tahun_ajaran' => $academicYear,
                'semester' => $semester,
                'q' => $search,
            ],
            'panelUrl' => $panelUrl,
            'canManageAssignments' => $canManageAssignments,
            'canManageCoordinator' => $canManageAssignments || $user->isTutor() || $user->roleModel()?->panel === 'guru',
            'assignmentData' => $assignmentData,
            'openAssignmentModal' => $openAssignmentModal,
            'initialManageTeacherId' => $initialManageTeacherId,
        ]);
    }

    /**
     * Simpan penugasan Guru Qur'an beserta daftar santri binaannya (khusus admin/super admin).
     * Mendukung penyimpanan massal semua guru (`assignments` / `assignments_json`) maupun satu guru (`teacher_id`).
     */
    public function syncAssignment(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeAdminManager($user);

        if ($request->filled('assignments_json') && ! $request->has('assignments')) {
            $decoded = json_decode((string) $request->input('assignments_json'), true);

            if (! is_array($decoded)) {
                throw ValidationException::withMessages([
                    'assignments' => 'Format data penugasan tidak valid.',
                ]);
            }

            $request->merge(['assignments' => $decoded]);
        }

        $isBatch = $request->has('assignments');

        if ($isBatch) {
            $validated = $request->validate([
                'tahun_ajaran' => ['required', 'string', 'max:20'],
                'semester' => ['required', 'integer', Rule::in([1, 2])],
                'assignments' => ['required', 'array', 'min:1'],
                'assignments.*.teacher_id' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')],
                'assignments.*.halaqah_name' => ['nullable', 'string', 'max:255'],
                'assignments.*.campus_id' => ['nullable', 'integer', Rule::exists('campuses', 'id')],
                'assignments.*.student_ids' => ['nullable', 'array'],
                'assignments.*.student_ids.*' => ['integer', Rule::exists('students', 'id')],
                'active_teacher_id' => ['nullable', 'integer'],
                'mode' => ['nullable', 'string', 'max:20'],
                'juz' => ['nullable', 'integer', 'min:1', 'max:28'],
                'q' => ['nullable', 'string', 'max:100'],
                'keep_open' => ['nullable', 'boolean'],
            ]);
        } else {
            $validated = $request->validate([
                'tahun_ajaran' => ['required', 'string', 'max:20'],
                'semester' => ['required', 'integer', Rule::in([1, 2])],
                'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')],
                'halaqah_name' => ['nullable', 'string', 'max:255'],
                'campus_id' => ['nullable', 'integer', Rule::exists('campuses', 'id')],
                'student_ids' => ['nullable', 'array'],
                'student_ids.*' => ['integer', Rule::exists('students', 'id')],
                'mode' => ['nullable', 'string', 'max:20'],
                'juz' => ['nullable', 'integer', 'min:1', 'max:28'],
                'q' => ['nullable', 'string', 'max:100'],
                'keep_open' => ['nullable', 'boolean'],
            ]);
        }

        $academicYear = trim($validated['tahun_ajaran']);
        $semester = (int) $validated['semester'];

        $rawItems = $isBatch
            ? array_values($validated['assignments'])
            : [[
                'teacher_id' => (int) $validated['teacher_id'],
                'halaqah_name' => $validated['halaqah_name'] ?? null,
                'campus_id' => $validated['campus_id'] ?? null,
                'student_ids' => $validated['student_ids'] ?? [],
            ]];

        $requestedTeacherIds = array_values(array_unique(array_map(
            fn (array $item): int => (int) $item['teacher_id'],
            $rawItems,
        )));

        $eligibleTeachers = $this->eligibleTeacherQuery()
            ->whereIn('id', $requestedTeacherIds)
            ->get()
            ->keyBy('id');

        $items = [];
        $seenStudentIds = [];

        foreach ($rawItems as $idx => $rawItem) {
            $tid = (int) $rawItem['teacher_id'];
            $teacher = $eligibleTeachers->get($tid);

            if (! $teacher) {
                $errorKey = $isBatch ? "assignments.{$idx}.teacher_id" : 'teacher_id';
                throw ValidationException::withMessages([
                    $errorKey => "Pengguna yang dipilih tidak dapat dijadikan Guru Qur'an.",
                ]);
            }

            $studentIds = array_values(array_unique(array_map('intval', $rawItem['student_ids'] ?? [])));

            foreach ($studentIds as $sid) {
                if (isset($seenStudentIds[$sid])) {
                    throw ValidationException::withMessages([
                        'assignments' => "Satu santri tidak dapat ditetapkan ke lebih dari satu Guru Qur'an secara bersamaan.",
                    ]);
                }
                $seenStudentIds[$sid] = $tid;
            }

            $items[] = [
                'teacher' => $teacher,
                'student_ids' => $studentIds,
                'halaqah_name' => $this->cleanText($rawItem['halaqah_name'] ?? null),
                'campus_id' => isset($rawItem['campus_id']) && $rawItem['campus_id'] !== '' ? (int) $rawItem['campus_id'] : null,
                'error_prefix' => $isBatch ? "assignments.{$idx}." : '',
            ];
        }

        DB::transaction(function () use ($academicYear, $semester, $items, $user): void {
            foreach ($items as $item) {
                $this->syncSingleTeacherAssignment(
                    $academicYear,
                    $semester,
                    $item['teacher'],
                    $item['student_ids'],
                    $item['halaqah_name'],
                    $item['campus_id'],
                    $user,
                    $item['error_prefix'],
                );
            }
        });

        $activeTeacherId = isset($validated['active_teacher_id']) ? (int) $validated['active_teacher_id'] : null;
        $focusTeacher = collect($items)
            ->pluck('teacher')
            ->first(fn (User $t): bool => $activeTeacherId !== null && $t->id === $activeTeacherId)
            ?? $items[0]['teacher'];

        $keepOpen = $request->boolean('keep_open');
        $mode = trim((string) ($validated['mode'] ?? 'leger'));
        $redirectParams = array_filter([
            'tahun_ajaran' => $academicYear,
            'semester' => $semester,
            'guru' => (string) $focusTeacher->id,
            'mode' => array_key_exists($mode, QuranJuziyah::MODES) ? $mode : 'leger',
            'juz' => $mode === 'juz_halaman' ? ($validated['juz'] ?? 1) : '',
            'q' => trim((string) ($validated['q'] ?? '')),
            'kelola' => $keepOpen ? '1' : '',
            'kelola_guru' => $keepOpen ? (string) $focusTeacher->id : '',
        ], fn ($v) => $v !== '' && $v !== null);

        $teacherCount = count($items);
        $totalStudents = array_sum(array_map(fn (array $item): int => count($item['student_ids']), $items));

        $statusMessage = $teacherCount === 1
            ? "Penugasan {$items[0]['teacher']->name} ({$totalStudents} santri) tersimpan."
            : "Penugasan {$teacherCount} Guru Qur'an ({$totalStudents} santri) tersimpan.";

        return redirect()
            ->route('rapot-quran.index', $redirectParams)
            ->with('status', $statusMessage);
    }

    /**
     * Sinkronkan satu Guru Qur'an beserta halaqah, santri, dan referensi rapot pada periode terpilih.
     *
     * @param  list<int>  $studentIds
     */
    private function syncSingleTeacherAssignment(
        string $academicYear,
        int $semester,
        User $teacher,
        array $studentIds,
        ?string $requestedHalaqahName,
        ?int $requestedCampusId,
        User $actingAdmin,
        string $errorPrefix = '',
    ): void {
        $teacherClasses = QuranClass::query()
            ->where('academic_year', $academicYear)
            ->where('teacher_id', $teacher->id)
            ->with('students:id')
            ->orderBy('id')
            ->get();

        if ($teacherClasses->isEmpty()) {
            $campusId = $requestedCampusId
                ?? ($studentIds !== [] ? Student::query()->whereIn('id', $studentIds)->value('campus_id') : null)
                ?? Campus::query()->orderBy('id')->value('id');

            if (! $campusId) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}campus_id" => 'Belum ada data kampus. Tambahkan kampus terlebih dahulu di panel admin.',
                ]);
            }

            if ($requestedHalaqahName !== null) {
                $exists = QuranClass::query()
                    ->where('campus_id', $campusId)
                    ->where('academic_year', $academicYear)
                    ->where('name', $requestedHalaqahName)
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages([
                        "{$errorPrefix}halaqah_name" => "Nama halaqah \"{$requestedHalaqahName}\" sudah digunakan pada tahun ajaran ini.",
                    ]);
                }
                $className = $requestedHalaqahName;
            } else {
                $className = $this->uniqueHalaqahName($campusId, $academicYear, "Halaqah {$teacher->name}");
            }

            $primaryClass = QuranClass::create([
                'campus_id' => $campusId,
                'academic_year' => $academicYear,
                'name' => $className,
                'teacher_id' => $teacher->id,
                'created_by' => $actingAdmin->id,
            ]);
            $teacherClasses = new EloquentCollection([$primaryClass]);
        } else {
            $primaryClass = $teacherClasses->first();

            if ($requestedHalaqahName !== null && $requestedHalaqahName !== $primaryClass->name) {
                $exists = QuranClass::query()
                    ->where('campus_id', $primaryClass->campus_id)
                    ->where('academic_year', $academicYear)
                    ->where('name', $requestedHalaqahName)
                    ->where('id', '!=', $primaryClass->id)
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages([
                        "{$errorPrefix}halaqah_name" => "Nama halaqah \"{$requestedHalaqahName}\" sudah digunakan pada tahun ajaran ini.",
                    ]);
                }

                $primaryClass->name = $requestedHalaqahName;
                $primaryClass->save();
            }
        }

        $teacherClassIds = $teacherClasses->pluck('id')->all();

        $previousFromClasses = DB::table('quran_class_student')
            ->whereIn('quran_class_id', $teacherClassIds)
            ->pluck('student_id')
            ->map(fn ($id): int => (int) $id);

        $previousFromTahsin = TahsinReport::query()
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->where(function (Builder $q) use ($teacher): void {
                $q->where('quran_teacher_id', $teacher->id)
                    ->orWhere(fn (Builder $sub) => $sub
                        ->whereNull('quran_teacher_id')
                        ->where('created_by', $teacher->id));
            })
            ->pluck('student_id')
            ->map(fn ($id): int => (int) $id);

        $previousFromTahfidz = TahfidzReport::query()
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->where(function (Builder $q) use ($teacher): void {
                $q->where('examiner_id', $teacher->id)
                    ->orWhere(fn (Builder $sub) => $sub
                        ->whereNull('examiner_id')
                        ->where('created_by', $teacher->id));
            })
            ->pluck('student_id')
            ->map(fn ($id): int => (int) $id);

        $previousStudentIds = $previousFromClasses
            ->merge($previousFromTahsin)
            ->merge($previousFromTahfidz)
            ->unique()
            ->values()
            ->all();

        $removedStudentIds = array_values(array_diff($previousStudentIds, $studentIds));

        // Pindahkan santri yang dipilih keluar dari halaqah guru lain pada tahun ajaran yang sama.
        if ($studentIds !== []) {
            $otherClassIds = QuranClass::query()
                ->where('academic_year', $academicYear)
                ->whereNotIn('id', $teacherClassIds)
                ->pluck('id');

            if ($otherClassIds->isNotEmpty()) {
                DB::table('quran_class_student')
                    ->whereIn('quran_class_id', $otherClassIds)
                    ->whereIn('student_id', $studentIds)
                    ->delete();
            }
        }

        // Lepas santri yang dibatalkan dari halaqah guru ini.
        if ($removedStudentIds !== []) {
            DB::table('quran_class_student')
                ->whereIn('quran_class_id', $teacherClassIds)
                ->whereIn('student_id', $removedStudentIds)
                ->delete();
        }

        // Pasang santri baru ke halaqah utama guru ini tanpa mengubah halaqah santri yang sudah tergabung.
        if ($studentIds !== []) {
            $alreadyAttached = DB::table('quran_class_student')
                ->whereIn('quran_class_id', $teacherClassIds)
                ->whereIn('student_id', $studentIds)
                ->pluck('student_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $toAttach = array_values(array_diff($studentIds, $alreadyAttached));
            if ($toAttach !== []) {
                $primaryClass->students()->syncWithoutDetaching($toAttach);
            }

            // Sinkronkan guru pada rapot periode berjalan yang sudah terlanjur dibuat.
            TahsinReport::query()
                ->where('academic_year', $academicYear)
                ->where('semester', $semester)
                ->whereIn('student_id', $studentIds)
                ->update(['quran_teacher_id' => $teacher->id]);

            TahfidzReport::query()
                ->where('academic_year', $academicYear)
                ->where('semester', $semester)
                ->whereIn('student_id', $studentIds)
                ->update(['examiner_id' => $teacher->id]);
        }

        if ($removedStudentIds !== []) {
            $fallbackCreatorId = $actingAdmin->isTutor() ? null : $actingAdmin->id;
            $this->clearTeacherFromReports($academicYear, $semester, $teacher->id, $fallbackCreatorId, $removedStudentIds);
        }
    }

    /**
     * Hapus seorang Guru Qur'an dari periode terpilih (khusus admin/super admin).
     * Nilai rapot santri yang sudah ada tetap aman dan tidak ikut terhapus.
     */
    public function removeTeacher(Request $request, User $teacher): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeAdminManager($user);

        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'integer', Rule::in([1, 2])],
            'mode' => ['nullable', 'string', 'max:20'],
            'juz' => ['nullable', 'integer', 'min:1', 'max:28'],
            'q' => ['nullable', 'string', 'max:100'],
            'keep_open' => ['nullable', 'boolean'],
        ]);

        $academicYear = trim($validated['tahun_ajaran']);
        $semester = (int) $validated['semester'];

        DB::transaction(function () use ($academicYear, $semester, $teacher, $user): void {
            $classes = QuranClass::query()
                ->where('academic_year', $academicYear)
                ->where('teacher_id', $teacher->id)
                ->get();

            foreach ($classes as $qc) {
                $qc->students()->detach();
                if ($qc->monthlyTargets()->exists()) {
                    $qc->update(['teacher_id' => null]);
                } else {
                    $qc->delete();
                }
            }

            $fallbackCreatorId = $user->isTutor() ? null : $user->id;
            $this->clearTeacherFromReports($academicYear, $semester, $teacher->id, $fallbackCreatorId);
        });

        $keepOpen = $request->boolean('keep_open');
        $mode = trim((string) ($validated['mode'] ?? 'leger'));
        $redirectParams = array_filter([
            'tahun_ajaran' => $academicYear,
            'semester' => $semester,
            'mode' => array_key_exists($mode, QuranJuziyah::MODES) ? $mode : 'leger',
            'juz' => $mode === 'juz_halaman' ? ($validated['juz'] ?? 1) : '',
            'q' => trim((string) ($validated['q'] ?? '')),
            'kelola' => $keepOpen ? '1' : '',
        ], fn ($v) => $v !== '' && $v !== null);

        return redirect()
            ->route('rapot-quran.index', $redirectParams)
            ->with('status', "Guru Qur'an {$teacher->name} dihapus dari periode {$academicYear}.");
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
            'page' => ['nullable', 'integer', 'min:1'],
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

                // --- Tahfidz + Surah Setoran (dinamis, bisa lebih dari 10) ---
                $target = $this->cleanText($input['tahfidz_target'] ?? null);
                $achievement = $this->cleanText($input['tahfidz_achievement'] ?? null);
                $status = $this->cleanText($input['tahfidz_status'] ?? null);
                $tahfidzNote = $this->cleanText($input['tahfidz_note'] ?? null);

                $surahEntries = [];
                foreach ((array) ($input['surahs'] ?? []) as $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }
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

        $page = (int) ($validated['page'] ?? 0);

        return redirect()
            ->route('rapot-quran.index', array_filter([
                'tahun_ajaran' => $academicYear,
                'semester' => $semester,
                'guru' => $guruKey,
                'mode' => 'leger',
                'q' => trim((string) ($validated['q'] ?? '')),
                'page' => $page > 1 ? $page : '',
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
            'page' => ['nullable', 'integer', 'min:1'],
            'juziyah' => ['nullable', 'array'],
            'juziyah.*' => ['nullable', 'array'],
            'juziyah.*.*' => ['nullable', 'integer', 'min:0', 'max:100'],
            'juziyah_examiners' => ['nullable', 'array'],
            'juziyah_examiners.*' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $academicYear = trim($validated['tahun_ajaran']);
        $semester = (int) $validated['semester'];
        $mode = $validated['mode'];
        $selectedJuz = max(1, min(28, (int) ($validated['juz'] ?? 1)));
        $juzNumber = QuranJuziyah::juzNumber($mode, $selectedJuz);
        $items = QuranJuziyah::itemsForMode($mode, $selectedJuz);
        $guruKey = trim((string) ($validated['guru'] ?? ''));
        $teacherId = ctype_digit($guruKey) ? (int) $guruKey : null;
        $matrix = $validated['juziyah'] ?? [];
        $examinerInputs = $validated['juziyah_examiners'] ?? [];

        $requestedExaminerIds = array_values(array_unique(array_filter(
            array_map(fn ($v): int => is_numeric($v) ? (int) $v : 0, array_values($examinerInputs)),
            fn (int $id): bool => $id > 0,
        )));

        if ($requestedExaminerIds !== []) {
            $validExaminerIds = $this->eligibleTeacherQuery()
                ->whereIn('id', $requestedExaminerIds)
                ->pluck('id')
                ->all();

            if (count($validExaminerIds) !== count($requestedExaminerIds)) {
                throw ValidationException::withMessages([
                    'juziyah_examiners' => 'Penguji juziyah harus dipilih dari daftar guru/staf.',
                ]);
            }
        }

        $candidateStudentIds = array_values(array_unique(array_map(
            'intval',
            array_merge(array_keys($matrix), array_keys($examinerInputs)),
        )));

        $existingStudentIds = Student::query()
            ->whereIn('id', $candidateStudentIds)
            ->when($allowedStudentIds !== null, fn (Builder $q) => $q->whereIn('id', $allowedStudentIds))
            ->pluck('id')
            ->all();

        $saved = 0;

        DB::transaction(function () use ($matrix, $examinerInputs, $existingStudentIds, $items, $juzNumber, $academicYear, $semester, $teacherId, $user, &$saved): void {
            foreach ($existingStudentIds as $studentId) {
                $hasScoresInput = array_key_exists($studentId, $matrix) || array_key_exists((string) $studentId, $matrix);
                $scoresByIndex = $matrix[$studentId] ?? $matrix[(string) $studentId] ?? [];

                $hasExaminerInput = array_key_exists($studentId, $examinerInputs) || array_key_exists((string) $studentId, $examinerInputs);
                $rawExaminer = $examinerInputs[$studentId] ?? $examinerInputs[(string) $studentId] ?? null;
                $selectedExaminerId = is_numeric($rawExaminer) && (int) $rawExaminer > 0 ? (int) $rawExaminer : null;

                $filledItems = [];
                if ($hasScoresInput && is_array($scoresByIndex)) {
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
                }

                $tahfidzReport = TahfidzReport::firstOrNew([
                    'student_id' => $studentId,
                    'semester' => $semester,
                    'academic_year' => $academicYear,
                ]);

                if (! $tahfidzReport->exists && $filledItems === [] && $selectedExaminerId === null) {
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
                if ($hasExaminerInput) {
                    $examinerMap = is_array($tahfidzReport->juziyah_examiners) ? $tahfidzReport->juziyah_examiners : [];
                    unset($examinerMap[$juzNumber], $examinerMap[(string) $juzNumber]);
                    if ($selectedExaminerId !== null) {
                        $examinerMap[(string) $juzNumber] = $selectedExaminerId;
                    }
                    $tahfidzReport->juziyah_examiners = $examinerMap === [] ? null : $examinerMap;
                }
                $tahfidzReport->save();

                if ($hasScoresInput) {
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

        $page = (int) ($validated['page'] ?? 0);

        return redirect()
            ->route('rapot-quran.index', array_filter([
                'tahun_ajaran' => $academicYear,
                'semester' => $semester,
                'guru' => $guruKey,
                'mode' => $mode,
                'juz' => $mode === 'juz_halaman' ? $selectedJuz : '',
                'q' => trim((string) ($validated['q'] ?? '')),
                'page' => $page > 1 ? $page : '',
            ], fn ($v) => $v !== ''))
            ->with('status', $message);
    }

    /**
     * Simpan Koordinator Qur'an untuk periode (tahun ajaran + semester).
     * Hanya admin/super admin. Dipakai sebagai fallback tanda tangan rapot Qur'an.
     */
    public function storeCoordinator(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $this->allowCoordinatorAccess($user);

        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'integer', Rule::in([1, 2])],
            'koordinator_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        $academicYear = trim($validated['tahun_ajaran']);
        $semester = (int) $validated['semester'];
        $coordinatorId = $validated['koordinator_id'] ?? null;

        $record = QuranCoordinator::query()
            ->firstOrNew(['academic_year' => $academicYear, 'semester' => $semester]);
        $record->user_id = $coordinatorId;
        $record->save();

        $message = $coordinatorId === null
            ? 'Koordinator Qur’an dihapus untuk periode ini.'
            : 'Koordinator Qur’an tersimpan.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()
            ->route('rapot-quran.index', [
                'tahun_ajaran' => $academicYear,
                'semester' => $semester,
            ])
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

        return Pdf::loadView('rapot-quran.pdf-bundle', ['sheets' => $sheets, 'tanggal' => $this->formatTanggalCetak($request)])
            ->setPaper([0, 0, 595.28, 935.43], 'portrait')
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

        return Pdf::loadView('rapot-quran.pdf-bundle', ['sheets' => $sheets, 'tanggal' => $this->formatTanggalCetak($request)])
            ->setPaper([0, 0, 595.28, 935.43], 'portrait')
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
            $nonEmptyGroups = $groupList->filter(fn (array $g): bool => $g['rows']->isNotEmpty())->values();
            $perPart = self::LEGER_CHUNK_SIZE;
            $totalItems = $nonEmptyGroups->count();
            $totalParts = max(1, (int) ceil($totalItems / $perPart));

            if (! $isPartialRequest && $totalParts > 1) {
                return $this->renderProgressView($request, $filename, $jenis, $juz, $scopeLabel, $academicYear, $semester, $totalItems, 'kelompok guru', $totalParts);
            }

            $chunkGroups = $nonEmptyGroups->slice(($part - 1) * $perPart, $perPart)->values();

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

        return Pdf::loadView('rapot-quran.pdf-bundle', ['sheets' => $sheets, 'tanggal' => $this->formatTanggalCetak($request)])
            ->setPaper([0, 0, 595.28, 935.43], 'portrait')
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
            'tanggal' => trim((string) $request->query('tanggal', '')),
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
    /**
     * Tanggal yang tampil di kop rapot cetak: ambil query `tanggal` (Y-m-d) bila valid, selain itu hari ini.
     */
    private function formatTanggalCetak(Request $request): string
    {
        return PrintDate::format($request);
    }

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

        $juziyahExaminerIds = $tahfidzByStudent
            ->flatMap(fn (TahfidzReport $report): array => is_array($report->juziyah_examiners) ? array_values($report->juziyah_examiners) : [])
            ->filter(fn ($id): bool => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $juziyahExaminersById = $juziyahExaminerIds !== []
            ? User::query()->whereIn('id', $juziyahExaminerIds)->get()->keyBy('id')
            : collect();

        $globalCoordinator = QuranCoordinator::query()
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->first();
        $globalCoordinatorUser = $globalCoordinator?->user_id
            ? User::query()->find($globalCoordinator->user_id)
            : null;

        $resolveJuziyahSigner = static function (?TahfidzReport $tahfidz, int $juzNumber, ?User $defaultTeacher) use ($juziyahExaminersById): ?User {
            $examinerId = $tahfidz?->examinerIdForJuz($juzNumber);
            if ($examinerId !== null && $juziyahExaminersById->has($examinerId)) {
                return $juziyahExaminersById->get($examinerId);
            }

            return $defaultTeacher;
        };

        $semesterLabel = $semester === 1 ? 'GANJIL' : 'GENAP';
        $sheets = [];

        foreach ($students as $student) {
            $tahsin = $tahsinByStudent->get($student->id);
            $tahfidz = $tahfidzByStudent->get($student->id);
            [$teacher] = $this->resolveTeacherForStudent($student, $tahsin, $tahfidz, null, $academicYear);
            $coordinator = $tahsin?->coordinator ?? $tahfidz?->coordinator ?? $globalCoordinatorUser;
            $kuttabLabel = $this->resolveKuttabLabel($student, $academicYear);
            $coordinatorNitp = $this->formatNitp($coordinator?->nip);
            $teacherNitp = $this->formatNitp($teacher?->nip);

            // Juziyah: juz lengkap (semua item terisi) masuk lampiran; juz belum
            // lengkap tercatat di lembar rapot utama (bukan lampiran).
            $groupedByJuz = $tahfidz
                ? $tahfidz->details->whereNotNull('juz')->groupBy('juz')->sortKeys()
                : collect();
            $juziyahProgres = [];
            foreach ($groupedByJuz as $juzKey => $juzDetails) {
                if (QuranJuziyah::isJuzLengkap($juzDetails, (int) $juzKey)) {
                    continue;
                }

                $rata2 = $juzDetails->avg('score');
                $juziyahProgres[] = [
                    'label' => 'Juz '.$juzKey.' — '.QuranJuziyah::juzProgressLabel((int) $juzKey, $juzDetails),
                    'items' => $juzDetails->values()->sortBy('sort_order')->all(),
                    'rata2' => $rata2,
                    'predikat' => QuranPredikat::labelFor($rata2),
                ];
            }

            if ($jenis === 'rapot' || $jenis === 'lengkap') {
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
                    'juziyahProgres' => $juziyahProgres,
                    'coordinator' => $coordinator,
                    'coordinatorNitp' => $coordinatorNitp,
                    'teacher' => $teacher,
                    'teacherNitp' => $teacherNitp,
                ];
            }

            if ($jenis === 'lampiran' || $jenis === 'lengkap') {
                if ($juz !== null) {
                    $details = $tahfidz?->details->where('juz', $juz)->values() ?? collect();
                    // Juz belum lengkap bukan juziyah → tidak keluar sebagai lampiran
                    // (progresnya tercatat di lembar rapot utama).
                    if (! QuranJuziyah::isJuzLengkap($details, $juz)) {
                        continue;
                    }

                    $juzSigner = $resolveJuziyahSigner($tahfidz, $juz, $teacher);
                    $sheets[] = [
                        'type' => 'lampiran',
                        'student' => $student,
                        'kuttabLabel' => $kuttabLabel,
                        'academicYear' => $academicYear,
                        'semesterLabel' => $semesterLabel,
                        'juz' => $juz,
                        'details' => $details,
                        'teacher' => $juzSigner,
                        'teacherNitp' => $this->formatNitp($juzSigner?->nip),
                    ];
                } else {
                    $mainSurahs = $tahfidz?->details->whereNull('juz')->values() ?? collect();
                    if ($mainSurahs->isNotEmpty()) {
                        $sheets[] = [
                            'type' => 'lampiran',
                            'student' => $student,
                            'kuttabLabel' => $kuttabLabel,
                            'academicYear' => $academicYear,
                            'semesterLabel' => $semesterLabel,
                            'juz' => null,
                            'subtitle' => "TAHFIDZUL QUR'AN — RINCIAN NILAI SURAH",
                            'details' => $mainSurahs,
                            'teacher' => $teacher,
                            'teacherNitp' => $teacherNitp,
                        ];
                    }

                    $groupedByJuz = $tahfidz
                        ? $tahfidz->details->whereNotNull('juz')->groupBy('juz')->sortKeysDesc()
                        : collect();

                    if ($groupedByJuz->isNotEmpty()) {
                        foreach ($groupedByJuz as $juzKey => $details) {
                            // Hanya juz lengkap (semua item terisi) yang dianggap juziyah
                            // dan keluar sebagai lampiran; sisanya tercatat di lembar utama.
                            if (! QuranJuziyah::isJuzLengkap($details, (int) $juzKey)) {
                                continue;
                            }

                            $juzInt = (int) $juzKey;
                            $juzSigner = $resolveJuziyahSigner($tahfidz, $juzInt, $teacher);
                            $sheets[] = [
                                'type' => 'lampiran',
                                'student' => $student,
                                'kuttabLabel' => $kuttabLabel,
                                'academicYear' => $academicYear,
                                'semesterLabel' => $semesterLabel,
                                'juz' => $juzInt,
                                'details' => $details->values(),
                                'teacher' => $juzSigner,
                                'teacherNitp' => $this->formatNitp($juzSigner?->nip),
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

    private function authorizeAdminManager(User $user): void
    {
        if (! $this->canManageAssignments($user)) {
            abort(Response::HTTP_FORBIDDEN, "Hanya admin atau super admin yang dapat mengatur guru dan santri Rapot Qur'an.");
        }
    }

    private function allowCoordinatorAccess(User $user): void
    {
        if (
            ! $user->isSuperAdmin()
            && ! $user->isTutor()
            && $user->roleModel()?->panel !== 'guru'
            && ! $this->canManageAssignments($user)
        ) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya guru atau staf admin yang dapat mengatur Koordinator Qur’an.');
        }
    }

    private function canManageAssignments(User $user): bool
    {
        $access = app(AccessControl::class);

        return $user->isSuperAdmin()
            || $access->grantsAdminMenu('tahsin-reports', $user)
            || $access->grantsAdminMenu('tahfidz-reports', $user);
    }

    /**
     * Batasi akses pengisian nilai: super admin, staf berizin rapot, dan seluruh guru
     * dapat melihat & mengisi nilai lintas semua Guru Qur'an (agar dapat saling membantu input nilai).
     * Peran lain (orang tua, santri, staf tanpa izin) ditolak.
     *
     * @return Collection<int, int>|null null = tanpa batasan
     */
    private function allowedStudentIds(User $user): ?Collection
    {
        if (
            $this->canManageAssignments($user)
            || $user->isTutor()
            || $user->roleModel()?->panel === 'guru'
        ) {
            return null;
        }

        abort(Response::HTTP_FORBIDDEN, "Anda tidak memiliki akses untuk mengisi nilai Qur'an.");
    }

    /**
     * Query pengguna yang layak menjadi Guru Qur'an (guru, super admin, dan staf selain orang tua/santri).
     */
    private function eligibleTeacherQuery(): Builder
    {
        $excludedRoles = Role::query()
            ->where('panel', 'ortu')
            ->pluck('key')
            ->merge(['parent', 'student'])
            ->unique()
            ->values()
            ->all();

        return User::query()
            ->whereNotIn('role', $excludedRoles)
            ->orderBy('name');
    }

    private function uniqueHalaqahName(int $campusId, string $academicYear, string $baseName): string
    {
        $candidate = $baseName;
        $suffix = 2;

        while (QuranClass::query()
            ->where('campus_id', $campusId)
            ->where('academic_year', $academicYear)
            ->where('name', $candidate)
            ->exists()) {
            $candidate = "{$baseName} ({$suffix})";
            $suffix++;
        }

        return $candidate;
    }

    /**
     * @param  list<int>|null  $studentIds  null = semua santri milik guru ini pada periode tersebut
     */
    private function clearTeacherFromReports(
        string $academicYear,
        int $semester,
        int $teacherId,
        ?int $fallbackCreatorId,
        ?array $studentIds = null,
    ): void {
        $scopeStudents = static fn (Builder $q): Builder => $studentIds === null
            ? $q
            : $q->whereIn('student_id', $studentIds);

        $scopeStudents(TahsinReport::query())
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->where('quran_teacher_id', $teacherId)
            ->update(['quran_teacher_id' => null]);

        $scopeStudents(TahsinReport::query())
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->whereNull('quran_teacher_id')
            ->where('created_by', $teacherId)
            ->update(['created_by' => $fallbackCreatorId]);

        $scopeStudents(TahfidzReport::query())
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->where('examiner_id', $teacherId)
            ->update(['examiner_id' => null]);

        $scopeStudents(TahfidzReport::query())
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->whereNull('examiner_id')
            ->where('created_by', $teacherId)
            ->update(['created_by' => $fallbackCreatorId]);
    }

    /**
     * Susun data modal pengaturan Guru Qur'an & Santri (selalu tanpa filter pencarian utama).
     *
     * @param  Collection<string, array<string, mixed>>|null  $precomputedUnfilteredGroups
     * @return array<string, mixed>
     */
    private function buildAssignmentModalData(
        string $academicYear,
        int $semester,
        ?Collection $precomputedUnfilteredGroups = null,
    ): array {
        $unfilteredGroups = $precomputedUnfilteredGroups
            ?? $this->buildTeacherGroups(null, $academicYear, $semester, '', null);

        $primaryClassesByTeacher = QuranClass::query()
            ->where('academic_year', $academicYear)
            ->whereNotNull('teacher_id')
            ->orderBy('id')
            ->get(['id', 'teacher_id', 'campus_id', 'name'])
            ->groupBy('teacher_id')
            ->map(fn (Collection $items): QuranClass => $items->first());

        $campuses = Campus::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Campus $c): array => ['id' => $c->id, 'name' => $c->name])
            ->values()
            ->all();

        $defaultCampusId = $campuses[0]['id'] ?? null;

        $studentTeacherMap = [];
        $configuredTeachers = [];

        foreach ($unfilteredGroups as $group) {
            if ($group['teacher_id'] === null) {
                continue;
            }

            $tid = (int) $group['teacher_id'];
            $studentIds = $group['rows']
                ->map(fn (array $row): int => (int) $row['student']->id)
                ->values()
                ->all();

            foreach ($studentIds as $sid) {
                $studentTeacherMap[$sid] = [
                    'teacher_id' => $tid,
                    'teacher_name' => $group['teacher_name'],
                ];
            }

            $primaryClass = $primaryClassesByTeacher->get($tid);

            $configuredTeachers[] = [
                'teacher_id' => $tid,
                'teacher_name' => $group['teacher_name'],
                'halaqah_name' => $primaryClass?->name ?? '',
                'campus_id' => $primaryClass?->campus_id ?? $defaultCampusId,
                'student_ids' => $studentIds,
                'is_saved' => true,
            ];
        }

        $assignedStudentIds = $unfilteredGroups
            ->flatMap(fn (array $g): Collection => $g['rows']->pluck('student.id'))
            ->unique()
            ->values()
            ->all();

        $allStudents = Student::query()
            ->where(function (Builder $q) use ($assignedStudentIds): void {
                $q->where('status', 'active');
                if ($assignedStudentIds !== []) {
                    $q->orWhereIn('id', $assignedStudentIds);
                }
            })
            ->with('rombels')
            ->orderBy('name')
            ->get(['id', 'campus_id', 'nis', 'name', 'kuttab', 'status'])
            ->map(fn (Student $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'nis' => (string) ($s->nis ?? ''),
                'kuttab' => $this->resolveKuttabLabel($s, $academicYear),
                'campus_id' => $s->campus_id,
                'status' => (string) ($s->status ?? 'active'),
                'teacher_id' => $studentTeacherMap[$s->id]['teacher_id'] ?? null,
                'teacher_name' => $studentTeacherMap[$s->id]['teacher_name'] ?? null,
            ])
            ->values()
            ->all();

        $rombelOptions = collect($allStudents)
            ->pluck('kuttab')
            ->filter(fn (string $label): bool => $label !== '' && $label !== '-')
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        $allTeachers = $this->eligibleTeacherQuery()
            ->get(['id', 'name', 'nip'])
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'nip' => (string) ($u->nip ?? ''),
            ])
            ->values()
            ->all();

        return [
            'configured_teachers' => $configuredTeachers,
            'all_teachers' => $allTeachers,
            'students' => $allStudents,
            'rombels' => $rombelOptions,
            'campuses' => $campuses,
            'default_campus_id' => $defaultCampusId,
        ];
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

        // Admin/super admin tetap melihat guru yang sudah ditambahkan ke periode ini walau santrinya belum dipilih.
        if ($allowedStudentIds === null && $search === '') {
            foreach ($halaqahClasses as $qc) {
                if (! $qc->teacher) {
                    continue;
                }
                $tKey = (string) $qc->teacher->id;
                if (! isset($buckets[$tKey])) {
                    $buckets[$tKey] = [
                        'key' => $tKey,
                        'teacher_id' => $qc->teacher->id,
                        'teacher_name' => $qc->teacher->name,
                        'halaqahs' => collect(),
                        'rows' => collect(),
                    ];
                }
                $buckets[$tKey]['halaqahs']->push($qc->name);
            }
        }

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
            $slotCount = max(10, $mainSurahs->count());
            $surahSlots = [];
            for ($slot = 0; $slot < $slotCount; $slot++) {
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
                'teacher_id' => $teacher?->id,
                'teacher_name' => $teacher?->name,
                'juziyah_examiner_id' => $activeJuzNumber !== null ? $tahfidz?->examinerIdForJuz($activeJuzNumber) : null,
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

    /**
     * Susun daftar nomor halaman ringkas (dengan elipsis '...') untuk navigasi pagination.
     *
     * @return list<int|string>
     */
    private function buildPaginationNumbers(int $current, int $total): array
    {
        if ($total <= 7) {
            return range(1, $total);
        }

        $pages = [1, $total, $current - 1, $current, $current + 1];
        if ($current <= 3) {
            array_push($pages, 2, 3, 4);
        }
        if ($current >= $total - 2) {
            array_push($pages, $total - 3, $total - 2, $total - 1);
        }

        $sorted = array_values(array_unique(array_filter(
            $pages,
            fn (int $p): bool => $p >= 1 && $p <= $total,
        )));
        sort($sorted);

        $result = [];
        foreach ($sorted as $idx => $p) {
            if ($idx > 0 && $p - $sorted[$idx - 1] > 1) {
                $result[] = '...';
            }
            $result[] = $p;
        }

        return $result;
    }

    private function cleanInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
