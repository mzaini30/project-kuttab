<?php

namespace App\Filament\Widgets;

use App\Models\Bill;
use App\Models\Campus;
use App\Models\Student;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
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
            Stat::make('Tutor / Guru', $tutors)
                ->description($campuses . ' kampus / rumah belajar')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info'),
            Stat::make('Tagihan Belum Bayar', $unpaidCount)
                ->description('Rp ' . number_format($unpaidTotal, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),
            Stat::make('Terbayar Bulan Ini', 'Rp ' . number_format($paidThisMonth, 0, ',', '.'))
                ->description('Pemasukan bulan berjalan')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];
    }
}
