<?php

namespace App\Filament\Widgets;

use App\Models\Campus;
use App\Services\AccessControl;
use Filament\Widgets\ChartWidget;

class StudentsPerCampusChart extends ChartWidget
{
    protected static ?string $heading = 'Santri per Kampus';

    protected static ?int $sort = 5;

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
        $campuses = Campus::withCount(['students' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Santri Aktif',
                    'data' => $campuses->pluck('students_count')->all(),
                    'backgroundColor' => ['#6366f1', '#22c55e', '#f59e0b', '#ef4444', '#06b6d4', '#8b5cf6'],
                ],
            ],
            'labels' => $campuses->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
