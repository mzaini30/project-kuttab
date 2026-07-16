<?php

namespace App\Filament\Ortu\Widgets;

use App\Models\Bill;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrtuStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();
        $childIds = $user->children()->pluck('students.id');

        $childrenCount = $childIds->count();

        $unpaid = Bill::whereIn('student_id', $childIds)->where('status', 'unpaid');
        $unpaidCount = (clone $unpaid)->count();
        $unpaidTotal = (clone $unpaid)->sum('amount');

        return [
            Stat::make('Anak Terdaftar', $childrenCount)
                ->description('Jumlah anak Anda')
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),
            Stat::make('Tagihan Belum Bayar', $unpaidCount)
                ->description('Rp ' . number_format($unpaidTotal, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($unpaidCount > 0 ? 'danger' : 'success'),
        ];
    }
}
