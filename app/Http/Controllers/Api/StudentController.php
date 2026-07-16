<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\BillResource;
use App\Http\Resources\ReportCardResource;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use ApiResponse;

    /**
     * Daftar anak (siswa) milik orang tua yang login.
     */
    public function children(Request $request): JsonResponse
    {
        $children = $request->user()->children()->with('campus')->get();

        return $this->successResponse(
            StudentResource::collection($children),
            'Daftar anak.'
        );
    }

    /**
     * Riwayat tagihan (SPP bulanan + biaya lain) seorang siswa.
     */
    public function spp(Request $request, Student $student): JsonResponse
    {
        $this->authorizeAccess($request, $student);

        $bills = $student->bills()
            ->with('feeType')
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->orderByDesc('created_at')
            ->get();

        return $this->successResponse([
            'student' => new StudentResource($student->load('campus')),
            'unpaid_count' => $bills->where('status', 'unpaid')->count(),
            'unpaid_total' => (int) $bills->where('status', 'unpaid')->sum('amount'),
            'payments' => BillResource::collection($bills),
        ], 'Riwayat tagihan.');
    }

    /**
     * Daftar rapot beserta nilai seorang siswa.
     */
    public function reportCards(Request $request, Student $student): JsonResponse
    {
        $this->authorizeAccess($request, $student);

        $reports = $student->reportCards()
            ->with('grades.subject')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        return $this->successResponse(
            ReportCardResource::collection($reports),
            'Daftar rapot.'
        );
    }

    /**
     * Riwayat absensi/kehadiran seorang siswa.
     */
    public function attendances(Request $request, Student $student): JsonResponse
    {
        $this->authorizeAccess($request, $student);

        $attendances = $student->attendances()
            ->with('schedule.subject')
            ->latest()
            ->get();

        return $this->successResponse(
            AttendanceResource::collection($attendances),
            'Riwayat absensi.'
        );
    }

    /**
     * Pastikan user berhak mengakses data siswa:
     * - Orang tua hanya boleh mengakses anaknya.
     * - Tutor & Super Admin diizinkan.
     */
    private function authorizeAccess(Request $request, Student $student): void
    {
        $user = $request->user();

        if ($user->isParent()) {
            $owns = $user->children()->where('students.id', $student->id)->exists();
            abort_unless($owns, 403, 'Siswa tersebut bukan anak Anda.');
        }
        // Tutor & super_admin: diizinkan (data internal lembaga)
    }
}
