<?php

namespace App\Filament\Widgets;

use App\Models\Bill;
use App\Services\AccessControl;
use Filament\Widgets\ChartWidget;

class BillStatusChart extends ChartWidget
{
    protected static ?string $heading = 'Status Tagihan';

    protected static ?int $sort = 6;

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
        $statuses = ['unpaid' => 'Belum Bayar', 'pending' => 'Menunggu', 'paid' => 'Lunas'];
        $counts = Bill::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Tagihan',
                    'data' => array_map(fn ($key) => (int) ($counts[$key] ?? 0), array_keys($statuses)),
                    'backgroundColor' => ['#ef4444', '#f59e0b', '#22c55e'],
                ],
            ],
            'labels' => array_values($statuses),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
