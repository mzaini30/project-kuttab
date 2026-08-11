<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\StudentPermit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menurunkan kehadiran per pertemuan menjadi kehadiran per hari.
 *
 * Presensi dicatat guru mapel tiap pertemuan, sedangkan daftar hadir dan rapot
 * berbicara dalam satuan hari. Seluruh aturan penerjemahannya dikumpulkan di
 * sini supaya matriks cetak dan angka pada rapot tidak pernah berbeda.
 *
 * Aturannya:
 *
 *  1. Hari dihitung tidak hadir hanya bila santri absen di SELURUH pertemuan
 *     hari itu yang presensinya sudah diisi.
 *  2. Absen sebagian dicatat sebagai "sebagian" — tampil di matriks, tetapi
 *     tidak menambah hitungan hari pada rapot.
 *  3. Bila status dalam sehari bercampur, yang menang: alpha > izin > sakit.
 *  4. Pertemuan yang presensinya belum diisi diabaikan seluruhnya. Belum
 *     diisi bukan berarti hadir.
 *  5. Surat izin yang sudah disetujui mengisi hari yang sama sekali belum
 *     punya catatan guru. Bila gurunya sudah mencatat, catatan guru menang —
 *     dialah yang tahu kondisi sebenarnya di kelas.
 */
class AttendanceRecap
{
    public const PRESENT = 'hadir';

    public const PARTIAL = 'sebagian';

    /** Huruf pada kolom KET daftar hadir. */
    public const SYMBOLS = ['sakit' => 'S', 'izin' => 'I', 'alpha' => 'A'];

    /** Status yang dihitung sebagai hari ketidakhadiran, urut prioritas. */
    private const PRIORITY = ['alpha', 'izin', 'sakit'];

    /**
     * Rekap kehadiran satu rombel pada rentang tanggal.
     *
     * `status` memuat status hari (hadir/sakit/izin/alpha); `partial` menandai
     * hari yang ketidakhadirannya hanya sebagian — statusnya tetap terbaca,
     * tetapi tidak ikut dihitung pada `totals`.
     *
     * @return array{
     *     students: Collection<int, Student>,
     *     dates: array<int, string>,
     *     status: array<int, array<string, string>>,
     *     partial: array<int, array<string, bool>>,
     *     totals: array<int, array{sakit: int, izin: int, alpha: int, sebagian: int}>,
     *     meetings: array<string, int>
     * }
     */
    public function forRombel(Rombel $rombel, Carbon $from, Carbon $to): array
    {
        $students = $rombel->students()->get();
        $roster = $students->pluck('id')->all();

        $byDate = $this->recordedEntries($rombel, $from, $to);

        $status = [];
        $partial = [];
        $totals = [];

        foreach ($roster as $studentId) {
            $status[$studentId] = [];
            $partial[$studentId] = [];
            $totals[$studentId] = ['sakit' => 0, 'izin' => 0, 'alpha' => 0, 'sebagian' => 0];
        }

        foreach ($byDate as $date => $entries) {
            $meetings = $entries->count();

            foreach ($roster as $studentId) {
                $absences = $entries
                    ->flatMap(fn (JournalEntry $entry) => $entry->absences
                        ->where('student_id', $studentId)
                        ->pluck('status'))
                    ->all();

                if ($absences === []) {
                    $status[$studentId][$date] = self::PRESENT;

                    continue;
                }

                $final = $this->dominant($absences);
                $status[$studentId][$date] = $final;

                // Masih sempat hadir di pertemuan lain hari itu — tercatat,
                // tetapi tidak menambah hitungan hari pada rapot.
                if (count($absences) < $meetings) {
                    $partial[$studentId][$date] = true;
                    $totals[$studentId]['sebagian']++;

                    continue;
                }

                $totals[$studentId][$final]++;
            }
        }

        $permitDates = $this->applyApprovedPermits($roster, $from, $to, $status, $totals);

        return [
            'students' => $students,
            'dates' => $byDate->keys()
                ->merge($permitDates)
                ->unique()
                ->sort()
                ->values()
                ->all(),
            'status' => $status,
            'partial' => $partial,
            'totals' => $totals,
            'meetings' => $byDate->map->count()->all(),
        ];
    }

    /**
     * Tambalkan surat izin yang sudah disetujui ke hari-hari yang belum punya
     * catatan guru sama sekali.
     *
     * Hari yang sudah punya status dari jurnal tidak disentuh — termasuk saat
     * jurnal menyatakan santrinya hadir, sebab bisa jadi izinnya batal dipakai.
     *
     * @param  array<int, int>  $roster
     * @param  array<int, array<string, string>>  $status
     * @param  array<int, array{sakit: int, izin: int, alpha: int, sebagian: int}>  $totals
     * @return array<int, string> tanggal yang baru muncul dari surat izin
     */
    protected function applyApprovedPermits(array $roster, Carbon $from, Carbon $to, array &$status, array &$totals): array
    {
        if ($roster === []) {
            return [];
        }

        $permits = StudentPermit::query()
            ->disetujui()
            ->whereIn('student_id', $roster)
            ->overlapping($from, $to)
            ->get();

        $added = [];

        foreach ($permits as $permit) {
            $studentId = $permit->student_id;

            foreach ($permit->coveredWorkdays($from, $to) as $date) {
                if (isset($status[$studentId][$date])) {
                    continue;
                }

                $status[$studentId][$date] = $permit->type;
                $totals[$studentId][$permit->type]++;
                $added[] = $date;
            }
        }

        return array_values(array_unique($added));
    }

    /**
     * Lambang satu sel matriks daftar hadir.
     *
     * Huruf besar = tidak hadir sehari penuh, huruf kecil = sebagian,
     * titik = hadir, kosong = tidak ada KBM tercatat.
     */
    public static function symbol(?string $status, bool $partial = false): string
    {
        if ($status === null) {
            return '';
        }

        if ($status === self::PRESENT) {
            return '·';
        }

        $letter = self::SYMBOLS[$status] ?? '?';

        return $partial ? strtolower($letter) : $letter;
    }

    /**
     * Isi rekap ketidakhadiran pada sekumpulan rapot dari jurnal.
     *
     * Rekap dihitung sekali per rombel & periode, bukan per rapot — satu rombel
     * berisi puluhan santri dan hasilnya sama untuk mereka semua.
     *
     * @param  iterable<int, ReportCard>  $cards
     * @return int jumlah rapot yang terisi
     */
    public function fillReportCards(iterable $cards): int
    {
        $recaps = [];
        $filled = 0;

        foreach ($cards as $card) {
            if (! $card->rombel_id || ! $card->rombel) {
                continue;
            }

            $key = $card->rombel_id.'|'.$card->semester.'|'.$card->academic_year;

            if (! isset($recaps[$key])) {
                [$from, $to] = $this->semesterRange((int) $card->semester, (string) $card->academic_year);
                $recaps[$key] = $this->forRombel($card->rombel, $from, $to);
            }

            $totals = $recaps[$key]['totals'][$card->student_id] ?? null;

            if ($totals === null) {
                continue;
            }

            $card->update([
                'sick_days' => $totals['sakit'],
                'permit_days' => $totals['izin'],
                'absent_days' => $totals['alpha'],
            ]);

            $filled++;
        }

        return $filled;
    }

    /**
     * Rentang tanggal satu semester.
     *
     * Tahun ajaran dianggap mulai Juli: semester ganjil Juli–Desember tahun
     * pertama, genap Januari–Juni tahun kedua.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function semesterRange(int $semester, string $academicYear): array
    {
        $years = array_map('trim', explode('/', $academicYear));
        $first = (int) ($years[0] ?: now()->year);
        $second = (int) ($years[1] ?? 0) ?: $first + 1;

        return $semester === 1
            ? [Carbon::create($first, 7, 1)->startOfDay(), Carbon::create($first, 12, 31)->endOfDay()]
            : [Carbon::create($second, 1, 1)->startOfDay(), Carbon::create($second, 6, 30)->endOfDay()];
    }

    /**
     * Pertemuan yang presensinya sudah diisi, dikelompokkan per tanggal.
     *
     * @return Collection<string, Collection<int, JournalEntry>>
     */
    protected function recordedEntries(Rombel $rombel, Carbon $from, Carbon $to): Collection
    {
        return JournalEntry::query()
            ->whereNotNull('held_on')
            ->whereNotNull('attendance_recorded_at')
            // whereDate, bukan whereBetween: kolom date disimpan lengkap dengan
            // jam, sehingga pertemuan pada tanggal terakhir rentang ("2026-12-31
            // 00:00:00" > "2026-12-31") akan terlewat begitu saja.
            ->whereDate('held_on', '>=', $from->toDateString())
            ->whereDate('held_on', '<=', $to->toDateString())
            ->whereHas('scoreSheet', fn ($query) => $query->where('rombel_id', $rombel->getKey()))
            ->with('absences')
            ->get()
            ->groupBy(fn (JournalEntry $entry): string => $entry->held_on->toDateString());
    }

    /**
     * Status yang menang bila dalam sehari bercampur.
     *
     * @param  array<int, string>  $statuses
     */
    protected function dominant(array $statuses): string
    {
        foreach (self::PRIORITY as $candidate) {
            if (in_array($candidate, $statuses, true)) {
                return $candidate;
            }
        }

        return 'alpha';
    }
}
