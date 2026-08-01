<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Mobile\Concerns\HandlesSheetForms;
use App\Models\TeacherAttendanceDay;
use App\Models\TeacherAttendancePeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Jurnal kehadiran guru sendiri, diisi di ponsel.
 *
 * Satu layar = satu hari. Periodenya (siklus 26 s.d. 25) dibuat sendiri saat
 * dibutuhkan, jadi guru tidak perlu tahu kapan siklusnya berganti.
 */
class TeacherAttendanceController extends Controller
{
    use HandlesSheetForms;

    public function index(Request $request): View
    {
        $date = $this->date($request);
        $period = TeacherAttendancePeriod::forDate($request->user(), $date);

        $day = $period->days()->whereDate('worked_on', $date->toDateString())->first();

        return view('mobile.kehadiran', [
            'period' => $period,
            'day' => $day,
            'date' => $date,
            'recap' => $period->recap(),
            'statuses' => TeacherAttendanceDay::STATUSES,
            'activityGroups' => TeacherAttendanceDay::ACTIVITY_GROUPS,
        ]);
    }

    public function simpan(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'string', 'in:'.implode(',', array_keys(TeacherAttendanceDay::STATUSES))],
            'tiba' => ['nullable', 'date_format:H:i'],
            'pulang' => ['nullable', 'date_format:H:i'],
            'terlambat' => ['nullable', 'boolean'],
            'kegiatan' => ['array'],
            'kegiatan.*' => ['string', 'in:'.implode(',', TeacherAttendanceDay::activityKeys())],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        $date = Carbon::parse($data['tanggal'])->startOfDay();
        $period = TeacherAttendancePeriod::forDate($request->user(), $date);

        $isian = [
            'status' => $data['status'],
            'arrived_at' => $data['tiba'] ?? null,
            'left_at' => $data['pulang'] ?? null,
            'is_late' => $request->boolean('terlambat'),
            'activities' => array_values($data['kegiatan'] ?? []),
            'notes' => $data['keterangan'] ?? null,
        ];

        // Kunci baris pada tanggal membuat kiriman ulang dari antrian luring
        // memperbarui hari yang sama, bukan menambah baris kembar. Dicari
        // dengan whereDate karena kolom date disimpan lengkap dengan jam.
        $day = $period->days()->whereDate('worked_on', $date->toDateString())->first();

        $day
            ? $day->update($isian)
            : $period->days()->create($isian + ['worked_on' => $date->toDateString()]);

        return $this->tersimpan($request, 'Kehadiran '.$date->translatedFormat('d M Y').' tersimpan.');
    }

    /**
     * Tanggal yang sedang dibuka, dari parameter `tanggal`.
     *
     * Tanggal di masa depan ditolak — jurnal kehadiran diisi setelah dijalani,
     * bukan direncanakan.
     */
    protected function date(Request $request): Carbon
    {
        $value = (string) $request->query('tanggal');
        $today = now()->startOfDay();

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return $today;
        }

        $date = Carbon::createFromFormat('Y-m-d', $value)->startOfDay();

        return $date->greaterThan($today) ? $today : $date;
    }
}
