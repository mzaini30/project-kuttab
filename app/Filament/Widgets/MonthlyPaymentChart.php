<?php

namespace App\Filament\Widgets;

use App\Models\Bill;
use App\Services\AccessControl;
use Filament\Widgets\ChartWidget;

class MonthlyPaymentChart extends ChartWidget
{
    protected static ?string $heading = 'Tren Pemasukan (Tahun Berjalan)';

    protected static ?int $sort = 7;

    /**
     * Grafik operasional bukan bagian poin 1 spesifikasi, jadi tidak
     * ditampilkan kepada peran yang panelnya hanya berisi dashboard
     * (mis. Kepala Kuttab).
     */
    public static function canView(): bool
    {
        return ! app(AccessControl::class)->isDashboardOnly();
    }

    protected function getData(): array
    {
        $year = now()->year;
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $totals = array_fill(1, 12, 0);
        Bill::where('status', 'paid')
            ->whereYear('paid_at', $year)
            ->get(['paid_at', 'amount'])
            ->each(function ($bill) use (&$totals) {
                if ($bill->paid_at) {
                    $totals[(int) $bill->paid_at->month] += $bill->amount;
                }
            });

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan (Rp)',
                    'data' => array_values($totals),
                    'borderColor' => '#6366f1',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.15)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $months,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
