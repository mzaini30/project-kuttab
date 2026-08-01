<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Mobile\Concerns\HandlesSheetForms;
use App\Models\JournalAbsence;
use App\Models\JournalEntry;
use App\Models\ScoreSheet;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Jurnal pembelajaran di ponsel — diisi guru sesaat setelah mengajar.
 *
 * Satu layar = satu pertemuan: tanggal, materi, jenis penilaian, dan presensi
 * seluruh santri sekelas. Seluruh keadaan pertemuan ikut terkirim tiap simpan,
 * sehingga aman diulang oleh antrian luring tanpa menggandakan data.
 */
class JournalController extends Controller
{
    use HandlesSheetForms;

    /** Batas atas nomor pertemuan yang boleh dikirim. */
    private const MAX_MEETING_NO = 60;

    public function index(ScoreSheet $sheet, Request $request): View
    {
        $this->authorizeSheet($sheet);

        $students = $this->students($sheet);
        $meetingNo = $this->boundedMeetingNo($request, $sheet);

        $entry = $sheet->journalEntries()
            ->with('absences')
            ->firstWhere('meeting_no', $meetingNo);

        return view('mobile.jurnal', [
            'sheet' => $sheet,
            'students' => $students,
            'entry' => $entry,
            'meetingNo' => $meetingNo,
            // Pemilih pertemuan dipakai bersama layar nilai, dan di sana
            // nomornya berbasis nol.
            'index' => $meetingNo - 1,
            'max' => $this->meetingCount($sheet),
            // [student_id => sakit|izin|alpha] — santri di luar daftar ini hadir.
            'absensi' => $entry
                ? $entry->absences->pluck('status', 'student_id')->all()
                : [],
            'jenisPenilaian' => JournalEntry::ASSESSMENT_TYPES,
        ]);
    }

    public function simpan(ScoreSheet $sheet, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeSheet($sheet);

        $data = $request->validate([
            'pertemuan' => ['required', 'integer', 'min:1', 'max:'.self::MAX_MEETING_NO],
            'tanggal' => ['nullable', 'date'],
            'materi' => ['nullable', 'string', 'max:2000'],
            'jenis' => ['array'],
            'jenis.*' => ['string', 'in:'.implode(',', array_keys(JournalEntry::ASSESSMENT_TYPES))],
            // Penanda bahwa layar presensi ikut terkirim. Tanpa ini, tidak ada
            // baris absen bisa berarti "semua hadir" atau "belum diisi".
            'presensi' => ['nullable', 'boolean'],
            'absen' => ['array'],
            'absen.*' => ['string', 'in:hadir,'.implode(',', array_keys(JournalAbsence::STATUSES))],
        ]);

        $entry = $sheet->journalEntries()->firstOrNew(['meeting_no' => (int) $data['pertemuan']]);

        $entry->fill([
            'held_on' => $data['tanggal'] ?? null,
            'topic' => $data['materi'] ?? null,
            'assessment_types' => array_values($data['jenis'] ?? []),
            'recorded_by' => $request->user()->id,
        ]);

        if ($request->boolean('presensi')) {
            // Waktu pencatatan pertama dipertahankan agar tidak bergeser tiap
            // kali jurnal yang sama dikirim ulang dari antrian.
            $entry->attendance_recorded_at ??= now();
        }

        $entry->save();

        $this->syncAbsences($entry, $this->students($sheet), $data['absen'] ?? []);

        return $this->tersimpan($request, 'Jurnal pertemuan '.$entry->meeting_no.' tersimpan.');
    }

    /**
     * Samakan daftar ketidakhadiran dengan keadaan yang dikirim.
     *
     * Formulir selalu mengirim status seluruh santri, jadi yang berubah menjadi
     * hadir harus dihapus barisnya — bukan sekadar ditimpa.
     *
     * @param  Collection<int, Student>  $students
     * @param  array<int|string, string>  $submitted
     */
    protected function syncAbsences(JournalEntry $entry, Collection $students, array $submitted): void
    {
        // Hanya santri pada daftar yang diterima, supaya id sembarang dari
        // kiriman yang sudah basi tidak menyelinap masuk.
        $roster = $students->pluck('id')->all();

        $absent = [];

        foreach ($submitted as $studentId => $status) {
            $studentId = (int) $studentId;

            if ($status === 'hadir' || ! in_array($studentId, $roster, true)) {
                continue;
            }

            $absent[$studentId] = $status;
        }

        $entry->absences()
            ->whereIn('student_id', $roster)
            ->whereNotIn('student_id', array_keys($absent) ?: [0])
            ->delete();

        foreach ($absent as $studentId => $status) {
            $entry->absences()->updateOrCreate(
                ['student_id' => $studentId],
                ['status' => $status],
            );
        }
    }

    /**
     * Daftar santri untuk presensi.
     *
     * Rombel adalah daftar hadir yang sebenarnya; baris lembar nilai hanya
     * dipakai bila lembar belum ditautkan ke rombel mana pun.
     *
     * @return Collection<int, Student>
     */
    protected function students(ScoreSheet $sheet): Collection
    {
        if ($sheet->rombel) {
            return $sheet->rombel->students()->get();
        }

        return $sheet->rows()
            ->with('student')
            ->get()
            ->map(fn ($row) => $row->student)
            ->filter()
            ->sortBy('name')
            ->values();
    }

    /**
     * Banyak tombol pertemuan yang ditampilkan — minimal sebanyak jurnal
     * cetak, lebih bila sudah ada pertemuan susulan.
     */
    protected function meetingCount(ScoreSheet $sheet): int
    {
        return max(
            ScoreSheet::JOURNAL_MEETINGS,
            (int) $sheet->journalEntries()->max('meeting_no')
        );
    }

    /**
     * Nomor pertemuan dari parameter `ke` — yang berbasis nol, mengikuti
     * pemilih pertemuan yang dipakai bersama layar nilai.
     */
    protected function boundedMeetingNo(Request $request, ScoreSheet $sheet): int
    {
        $index = max(0, min($this->meetingCount($sheet) - 1, (int) $request->integer('ke')));

        return $index + 1;
    }
}
