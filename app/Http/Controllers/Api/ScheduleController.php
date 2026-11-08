<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScheduleResource;
use App\Models\Schedule;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    use ApiResponse;

    /**
     * Menampilkan jadwal sesuai peran user yang login:
     * - Parent  : jadwal seluruh anaknya (siswa).
     * - Tutor   : jadwal yang diampunya.
     * - Super Admin : semua jadwal.
     *
     * Mendukung filter tanggal opsional melalui query ?date=YYYY-MM-DD.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Schedule::query()
            ->with(['subject', 'tutor', 'campus'])
            ->orderBy('start_time');

        switch ($user->role) {
            case 'parent':
                // ID siswa (anak) dari orang tua ini
                $childIds = $user->children()->pluck('students.id');
                $query->whereHas('students', fn ($q) => $q->whereIn('students.id', $childIds));
                // Sertakan info siswa peserta yang merupakan anak si parent
                $query->with(['students' => fn ($q) => $q->whereIn('students.id', $childIds)]);
                break;

            case 'tutor':
                $query->where('tutor_id', $user->id);
                break;

            case 'super_admin':
                break;
            default:
                abort(403);
        }

        // Filter tanggal opsional
        if ($request->filled('date')) {
            $query->whereDate('start_time', $request->input('date'));
        }

        $schedules = $query->get();

        return $this->successResponse(
            ScheduleResource::collection($schedules),
            'Daftar jadwal.'
        );
    }
}
