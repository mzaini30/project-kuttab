<?php

namespace App\Filament\Widgets;

use App\Models\Announcement;
use App\Models\User;
use App\Services\AccessControl;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pengumuman — poin 1 spesifikasi.
 *
 * Terpasang di ketiga panel: admin, Portal Guru, dan Portal Orang Tua.
 * Pengumuman bersasaran "Semua" tampil di dashboard peran mana pun, sedangkan
 * yang bersasaran khusus hanya sampai ke pembacanya — penyaringnya
 * {@see User::announcementAudience()}.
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
     * Pengumuman yang boleh dibaca pengguna yang sedang login.
     *
     * @return Builder<Announcement>
     */
    protected static function bacaan(): Builder
    {
        $query = Announcement::query()->active();
        $sasaran = auth()->user()?->announcementAudience();

        return $sasaran === null ? $query : $query->forAudience($sasaran);
    }

    /**
     * Sama seperti widget kajian: bagian tetap poin 1 spesifikasi bagi peran
     * yang panelnya hanya dashboard, disembunyikan saat kosong bagi yang lain.
     */
    public static function canView(): bool
    {
        if (app(AccessControl::class)->isDashboardOnly()) {
            return true;
        }

        return static::bacaan()->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                static::bacaan()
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
                    ->wrap()
                    // Cuplikan isinya ikut tampil supaya pembaca tahu inti
                    // pengumuman tanpa harus membuka detailnya lebih dulu.
                    ->description(fn (Announcement $record): string => $record->excerpt()),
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
            ])
            ->actions([
                static::bacaAction(),
            ])
            // Seluruh barisnya bisa diklik, bukan cuma tombolnya — di layar
            // ponsel tombol aksi kerap tergeser ke luar pandangan.
            ->recordAction('baca');
    }

    /**
     * Membuka isi pengumuman.
     *
     * Guru dan wali tidak punya menu Humas, jadi tanpa aksi ini judulnya
     * terbaca tapi isinya tidak pernah bisa dibuka dari mana pun.
     */
    protected static function bacaAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('baca')
            ->label('Baca')
            ->icon('heroicon-o-book-open')
            ->color('gray')
            ->modalHeading(fn (Announcement $record): string => $record->title)
            ->modalContent(fn (Announcement $record) => view(
                'filament.widgets.pengumuman-detail',
                ['record' => $record->loadMissing(['campus', 'author'])],
            ))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}
