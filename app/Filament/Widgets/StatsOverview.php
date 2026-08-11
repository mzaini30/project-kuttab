<?php

namespace App\Filament\Widgets;

use App\Models\Bill;
use App\Models\Campus;
use App\Models\JournalAbsence;
use App\Models\JournalEntry;
use App\Models\Student;
use App\Models\TeacherAttendanceDay;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // Dihitung sekali; keduanya dipakai untuk nilai sekaligus warnanya.
        $kehadiranSantri = $this->hitungKehadiranSantri();
        $kehadiranAsatidz = $this->hitungKehadiranAsatidz();

        $activeStudents = Student::where('status', 'active')->count();
        $tutors = User::where('role', 'tutor')->count();
        $campuses = Campus::count();

        $unpaid = Bill::where('status', 'unpaid');
        $unpaidCount = (clone $unpaid)->count();
        $unpaidTotal = (clone $unpaid)->sum('amount');

        $paidThisMonth = Bill::where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        return [
            Stat::make('Santri Aktif', $activeStudents)
                ->description('Total santri berstatus aktif')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('success'),
            Stat::make('Asatidz / Guru', $tutors)
                ->description($campuses.' kampus / rumah belajar')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info'),
            Stat::make('Kehadiran Santri', $this->persen($kehadiranSantri))
                ->description('Bulan berjalan, dari presensi jurnal')
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color($this->warna($kehadiranSantri)),
            Stat::make('Kehadiran Asatidz', $this->persen($kehadiranAsatidz))
                ->description('Bulan berjalan, dari jurnal kehadiran')
                ->descriptionIcon('heroicon-m-identification')
                ->color($this->warna($kehadiranAsatidz)),
            Stat::make('Tagihan Belum Bayar', $unpaidCount)
                ->description('Rp '.number_format($unpaidTotal, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),
            Stat::make('Terbayar Bulan Ini', 'Rp '.number_format($paidThisMonth, 0, ',', '.'))
                ->description('Pemasukan bulan berjalan')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];
    }

    /**
     * Kehadiran santri bulan berjalan, diturunkan dari presensi jurnal.
     *
     * Penyebutnya jumlah "kursi" pertemuan — tiap pertemuan yang presensinya
     * sudah diisi dikalikan jumlah santri rombelnya. Pembilangnya kursi itu
     * dikurangi baris ketidakhadiran. Pertemuan yang belum dipresensi tidak
     * ikut dihitung, sejalan dengan aturan pada AttendanceRecap.
     */
    protected function hitungKehadiranSantri(): ?float
    {
        // Berapa pertemuan berpresensi bulan ini, per rombel.
        $perRombel = JournalEntry::query()
            ->join('score_sheets', 'score_sheets.id', '=', 'journal_entries.score_sheet_id')
            ->whereNotNull('journal_entries.attendance_recorded_at')
            ->whereNotNull('score_sheets.rombel_id')
            ->whereMonth('journal_entries.held_on', now()->month)
            ->whereYear('journal_entries.held_on', now()->year)
            ->groupBy('score_sheets.rombel_id')
            ->selectRaw('score_sheets.rombel_id, count(*) as pertemuan')
            ->pluck('pertemuan', 'rombel_id');

        if ($perRombel->isEmpty()) {
            return null;
        }

        $jumlahSantri = DB::table('rombel_student')
            ->whereIn('rombel_id', $perRombel->keys())
            ->groupBy('rombel_id')
            ->selectRaw('rombel_id, count(*) as santri')
            ->pluck('santri', 'rombel_id');

        $kursi = 0;

        foreach ($perRombel as $rombelId => $pertemuan) {
            $kursi += $pertemuan * (int) ($jumlahSantri[$rombelId] ?? 0);
        }

        if ($kursi === 0) {
            return null;
        }

        // Penyaringnya harus persis sama dengan yang membentuk $kursi di atas
        // — termasuk rombel_id yang tidak kosong. Tanpa itu, ketidakhadiran
        // pada lembar yang tidak terikat rombel ikut terkurangkan dari kursi
        // yang tidak pernah menghitungnya, dan persentasenya jadi terlalu kecil.
        $absen = JournalAbsence::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_absences.journal_entry_id')
            ->join('score_sheets', 'score_sheets.id', '=', 'journal_entries.score_sheet_id')
            ->whereNotNull('journal_entries.attendance_recorded_at')
            ->whereNotNull('score_sheets.rombel_id')
            ->whereMonth('journal_entries.held_on', now()->month)
            ->whereYear('journal_entries.held_on', now()->year)
            ->count();

        return max(0, ($kursi - $absen) / $kursi);
    }

    /**
     * Kehadiran asatidz bulan berjalan dari Jurnal Kehadiran Asatidzah.
     * Terlambat tetap terhitung hadir, mengikuti aturan yang sudah dipakai
     * rekap kehadiran guru.
     */
    protected function hitungKehadiranAsatidz(): ?float
    {
        $hari = TeacherAttendanceDay::query()
            ->whereMonth('worked_on', now()->month)
            ->whereYear('worked_on', now()->year);

        $total = (clone $hari)->count();

        if ($total === 0) {
            return null;
        }

        return (clone $hari)->where('status', 'hadir')->count() / $total;
    }

    protected function persen(?float $rate): string
    {
        return $rate === null ? '—' : number_format($rate * 100, 1, ',', '.').'%';
    }

    protected function warna(?float $rate): string
    {
        return match (true) {
            $rate === null => 'gray',
            $rate >= 0.9 => 'success',
            $rate >= 0.75 => 'warning',
            default => 'danger',
        };
    }
}
