<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    use ApiResponse;

    /**
     * Submit presensi/logbook harian siswa beserta upload foto/attachment.
     *
     * Aturan:
     * - Pengirim (submitted_by) adalah user yang login (orang tua atau tutor).
     * - Orang tua hanya boleh mengisi presensi untuk anaknya sendiri.
     * - Tutor boleh mengisi presensi untuk siswa pada jadwal yang diampunya.
     * - Siswa harus terdaftar pada jadwal terkait.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'status' => ['required', Rule::in(['present', 'absent', 'sick', 'permit'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'image', 'max:5120'], // maks 5MB
        ]);

        $studentId = (int) $validated['student_id'];
        $schedule = Schedule::findOrFail($validated['schedule_id']);

        // Otorisasi berdasarkan peran pengirim
        if ($user->isParent()) {
            $isChild = $user->children()->where('students.id', $studentId)->exists();
            if (! $isChild) {
                return $this->errorResponse('Siswa tersebut bukan anak Anda.', 403);
            }
        } elseif ($user->isTutor()) {
            if ($schedule->tutor_id !== $user->id) {
                return $this->errorResponse('Anda bukan tutor pada jadwal ini.', 403);
            }
        } else {
            return $this->errorResponse('Peran Anda tidak diizinkan mengisi presensi.', 403);
        }

        // Pastikan siswa terdaftar pada jadwal
        $isEnrolled = $schedule->students()->where('students.id', $studentId)->exists();
        if (! $isEnrolled) {
            return $this->errorResponse('Siswa tidak terdaftar pada jadwal ini.', 422);
        }

        // Simpan lampiran bila ada
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('attendances', 'public');
        }

        $attendance = Attendance::create([
            'schedule_id' => $validated['schedule_id'],
            'student_id' => $studentId,
            'submitted_by' => $user->id,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'attachment' => $attachmentPath,
        ]);

        $attendance->load(['schedule.subject', 'schedule.tutor', 'student.campus']);

        return $this->successResponse(
            new AttendanceResource($attendance),
            'Presensi berhasil dikirim.',
            201
        );
    }
}
