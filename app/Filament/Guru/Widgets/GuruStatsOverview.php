<?php

namespace App\Filament\Guru\Widgets;

use App\Models\Schedule;
use App\Models\TahfidzReport;
use App\Models\TahsinReport;
use App\Models\ReportCard;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GuruStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $tutorId = auth()->id();

        $todaySchedules = Schedule::where('tutor_id', $tutorId)
            ->whereDate('start_time', today())
            ->count();

        $totalSchedules = Schedule::where('tutor_id', $tutorId)->count();

        // Jumlah santri unik yang diampu (dari jadwal tutor ini)
        $studentCount = Schedule::where('tutor_id', $tutorId)
            ->withCount('students')
            ->get()
            ->sum('students_count');

        $reportsCreated = ReportCard::where('created_by', $tutorId)->count()
            + TahsinReport::where('created_by', $tutorId)->count()
            + TahfidzReport::where('created_by', $tutorId)->count();

        return [
            Stat::make('Jadwal Hari Ini', $todaySchedules)
                ->description('Total jadwal: ' . $totalSchedules)
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('success'),
            Stat::make('Peserta Didik', $studentCount)
                ->description('Total peserta pada jadwal Anda')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info'),
            Stat::make('Rapot Dibuat', $reportsCreated)
                ->description('Akademik + Tahsin + Tahfidz')
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('primary'),
        ];
    }
}
