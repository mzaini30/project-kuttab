<?php

namespace App\Filament\Widgets;

use App\Models\AcademicCalendarEvent;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Reminder Kalender Akademik — poin 1 spesifikasi.
 *
 * Menampilkan kegiatan terdekat yang belum lewat. Kegiatan yang hari ini tepat
 * jatuh pada titik reminder (H-7/H-3/H-1 sesuai kolom template) ditandai
 * khusus supaya menonjol di antara yang lain.
 *
 * Tidak ada tautan ke halaman kegiatan: dashboard ini juga dilihat Kepala
 * Kuttab yang tidak diberi izin membuka menu mana pun.
 */
class PengingatKalender extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Reminder Kalender Akademik';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AcademicCalendarEvent::query()
                    ->aktif()
                    ->bukanKajian()
                    ->mendatang()
                    ->orderBy('start_date')
                    ->limit(8)
            )
            ->paginated(false)
            ->emptyStateHeading('Belum ada kegiatan mendatang')
            ->emptyStateDescription('Impor Kalender Pendidikan lewat menu Akademik untuk mengisinya.')
            ->columns([
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Tanggal')
                    ->state(fn (AcademicCalendarEvent $record): string => $record->date_label),
                Tables\Columns\TextColumn::make('name')
                    ->label('Kegiatan')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (AcademicCalendarEvent $record): ?string => $record->person_in_charge),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('countdown')
                    ->label('Hitung Mundur')
                    ->state(fn (AcademicCalendarEvent $record): string => $record->countdown_label)
                    ->badge()
                    ->color(fn (AcademicCalendarEvent $record): string => match (true) {
                        $record->isBerlangsung() => 'success',
                        $record->daysUntilStart() <= 1 => 'danger',
                        $record->daysUntilStart() <= 7 => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('reminder')
                    ->label('Pengingat')
                    ->state(function (AcademicCalendarEvent $record): string {
                        $titik = $record->reminderDueToday();

                        return $titik === null ? '—' : "Jatuh H-{$titik} hari ini";
                    })
                    ->badge()
                    ->color(fn (AcademicCalendarEvent $record): string => $record->reminderDueToday() === null ? 'gray' : 'danger'),
            ]);
    }
}
