<?php

namespace App\Filament\Widgets;

use App\Models\Announcement;
use App\Services\AccessControl;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Pengumuman — poin 1 spesifikasi.
 *
 * Memakai scope `active()` pada model Announcement, jadi draf dan pengumuman
 * yang sudah kedaluwarsa tidak ikut tampil.
 */
class PengumumanTerbaru extends BaseWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Pengumuman';

    /**
     * Sama seperti widget kajian: bagian tetap poin 1 spesifikasi bagi peran
     * yang panelnya hanya dashboard, disembunyikan saat kosong bagi yang lain.
     */
    public static function canView(): bool
    {
        if (app(AccessControl::class)->isDashboardOnly()) {
            return true;
        }

        return Announcement::query()->active()->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Announcement::query()
                    ->active()
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('published_at')
                    ->limit(5)
            )
            ->paginated(false)
            ->emptyStateHeading('Belum ada pengumuman tayang')
            ->emptyStateDescription('Pengumuman dibuat lewat menu Humas.')
            ->columns([
                Tables\Columns\IconColumn::make('is_pinned')
                    ->label('')
                    ->boolean()
                    ->trueIcon('heroicon-s-bookmark')
                    ->falseIcon('')
                    ->trueColor('warning'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul')
                    ->weight('medium')
                    ->wrap(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Announcement::categoryOptions()[$state] ?? (string) $state)
                    ->color('gray'),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Tayang')
                    ->since(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Berlaku Sampai')
                    ->date('d M Y')
                    ->placeholder('—'),
            ]);
    }
}
