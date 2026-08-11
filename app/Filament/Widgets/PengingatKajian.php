<?php

namespace App\Filament\Widgets;

use App\Models\AcademicCalendarEvent;
use App\Services\AccessControl;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Reminder Kajian — poin 1 spesifikasi, dipisahkan dari kalender akademik.
 *
 * Sumbernya tabel yang sama; yang membedakan hanya kategorinya. Templatenya
 * memang belum memuat kategori Kajian, jadi kegiatan kajian ditandai dengan
 * memilih kategori "Kajian" saat menambah atau menyunting kegiatan.
 *
 * Widget disembunyikan selama belum ada kajian terjadwal supaya dashboard
 * tidak dipenuhi kotak kosong.
 */
class PengingatKajian extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Reminder Kajian';

    /**
     * Bagi peran yang panelnya hanya berisi dashboard (mis. Kepala Kuttab),
     * widget ini bagian tetap dari poin 1 spesifikasi — tetap ditampilkan
     * meski kosong, supaya keadaan "belum ada kajian" terbaca sebagai
     * keterangan, bukan seolah fiturnya tidak ada.
     *
     * Bagi pengguna lain yang dashboardnya sudah padat, kotak kosong hanya
     * jadi gangguan, jadi disembunyikan.
     */
    public static function canView(): bool
    {
        if (app(AccessControl::class)->isDashboardOnly()) {
            return true;
        }

        return AcademicCalendarEvent::query()->aktif()->kajian()->mendatang()->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AcademicCalendarEvent::query()
                    ->aktif()
                    ->kajian()
                    ->mendatang()
                    ->orderBy('start_date')
                    ->limit(5)
            )
            ->paginated(false)
            ->emptyStateHeading('Belum ada kajian terjadwal')
            ->emptyStateDescription('Kajian dicatat di Kalender Pendidikan dengan kategori "Kajian".')
            ->columns([
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Tanggal')
                    ->state(fn (AcademicCalendarEvent $record): string => $record->date_label)
                    ->description(fn (AcademicCalendarEvent $record): ?string => $record->start_time
                        ? 'Pukul '.substr((string) $record->start_time, 0, 5)
                        : null),
                Tables\Columns\TextColumn::make('name')
                    ->label('Kajian')
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (AcademicCalendarEvent $record): ?string => $record->description),
                Tables\Columns\TextColumn::make('location')
                    ->label('Lokasi')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('person_in_charge')
                    ->label('Pemateri / PJ')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('countdown')
                    ->label('Hitung Mundur')
                    ->state(fn (AcademicCalendarEvent $record): string => $record->countdown_label)
                    ->badge()
                    ->color(fn (AcademicCalendarEvent $record): string => $record->daysUntilStart() <= 1 ? 'danger' : 'gray'),
            ]);
    }
}
