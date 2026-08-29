<?php

namespace App\Services;

use App\Models\TeacherAttendanceDay;
use App\Models\TeacherAttendancePeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rekap Kehadiran Asatidzah satu siklus — satu baris per guru.
 *
 * Kolomnya sepadan baris rekap pada berkas "Jurnal Kehadiran Asatidzah.xlsx"
 * (Izin/Sakit, Terlambat, lalu seluruh kolom kegiatan), ditambah Hari Terisi
 * dan Hadir sebagai penyebutnya. Dikumpulkan di sini supaya tampilan layar,
 * cetakan PDF, dan berkas Excel selalu memakai kolom dan angka yang sama.
 */
class TeacherAttendanceRecap
{
    /**
     * Kolom angka rekap, urut seperti berkas aslinya.
     *
     * @return array<string, string> kunci => judul kolom
     */
    public function columns(): array
    {
        return [
            'hari_terisi' => 'Hari Terisi',
            'hadir' => 'Hadir',
            'izin_sakit' => 'Izin/Sakit',
            'terlambat' => 'Terlambat',
        ] + TeacherAttendanceDay::activities();
    }

    /**
     * Seluruh baris rekap pada siklus yang memuat $anchor.
     *
     * @return array{
     *     start: Carbon,
     *     end: Carbon,
     *     columns: array<string, string>,
     *     rows: Collection<int, array{nama: string, angka: array<string, int>}>,
     *     totals: array<string, int>
     * }
     */
    public function forCycle(?Carbon $anchor = null): array
    {
        [$start, $end] = TeacherAttendancePeriod::boundsFor($anchor ?? now());

        $columns = $this->columns();

        $rows = TeacherAttendancePeriod::query()
            ->whereDate('period_start', $start->toDateString())
            ->with(['user', 'days'])
            ->get()
            ->sortBy(fn (TeacherAttendancePeriod $period): string => $period->user?->name ?? '')
            ->values()
            ->map(function (TeacherAttendancePeriod $period) use ($columns): array {
                $recap = $period->recap();

                $angka = [
                    'hari_terisi' => $period->days->count(),
                    'hadir' => $recap['hadir'],
                    'izin_sakit' => $recap['izin_sakit'],
                    'terlambat' => $recap['terlambat'],
                ];

                foreach (array_keys($columns) as $key) {
                    $angka[$key] ??= $recap['activities'][$key] ?? 0;
                }

                return [
                    'nama' => $period->user?->name ?? '—',
                    'angka' => $angka,
                    'keterangan' => $this->keteranganFor($period),
                ];
            });

        $totals = [];

        foreach (array_keys($columns) as $key) {
            $totals[$key] = (int) $rows->sum(fn (array $row): int => $row['angka'][$key]);
        }

        return [
            'start' => $start,
            'end' => $end,
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Gabungan keterangan harian satu guru pada siklus itu, tiap baris
     * "tgl: keterangan" — supaya rekap ringkasan tetap membawa alasan di
     * balik angkanya, tidak cuma cacahannya.
     */
    protected function keteranganFor(TeacherAttendancePeriod $period): string
    {
        return $period->days
            ->filter(fn (TeacherAttendanceDay $day): bool => filled($day->notes))
            ->map(fn (TeacherAttendanceDay $day): string => $day->worked_on->translatedFormat('j/n').': '.$day->notes)
            ->implode('; ');
    }

    /**
     * Siklus 12 bulan terakhir, dari yang terbaru — pilihan pada penyaring.
     *
     * @return array<string, string> tanggal mulai (Y-m-d) => label rentang
     */
    public function cycleOptions(): array
    {
        $current = TeacherAttendancePeriod::boundsFor(now())[0];
        $options = [];

        foreach (range(0, 11) as $offset) {
            [$start, $end] = TeacherAttendancePeriod::boundsFor(
                $current->copy()->subMonthsNoOverflow($offset)
            );

            $options[$start->toDateString()] = $start->translatedFormat('j M')
                .' – '.$end->translatedFormat('j M Y');
        }

        return $options;
    }

    /**
     * Tanggal acuan siklus dari string "Y-m-d"; jatuh ke siklus berjalan bila
     * kosong atau tidak berbentuk tanggal.
     */
    public function anchorFrom(?string $value): Carbon
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return now();
        }

        return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
    }
}
