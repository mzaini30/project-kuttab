<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\FosterSponsorshipResource;
use App\Models\FosterSponsorship;
use App\Services\FosterReminderService;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * Reminder Wali Asuh — daftar ikatan asuh yang siklus berjalannya belum
 * lunas, lengkap dengan status jadwal reminder dan aksi kirim WA.
 *
 * Halaman ini tidak menyimpan apa pun; datanya turunan dari setoran yang
 * sudah tercatat di Laporan Pembiayaan.
 */
class ReminderWaliAsuh extends Page implements HasTable
{
    use HasAccessControl;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationGroup = 'Humas';

    protected static ?string $title = 'Reminder Wali Asuh';

    protected static ?string $navigationLabel = 'Reminder Wali Asuh';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.reminder-wali-asuh';

    /**
     * Jumlah yang jatuh jadwal hari ini, ditampilkan sebagai badge di sidebar.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = app(FosterReminderService::class)->dueForScheduledReminder()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function table(Table $table): Table
    {
        $reminders = app(FosterReminderService::class);

        return $table
            ->query(
                FosterSponsorship::query()
                    ->whereIn('id', $reminders->outstandingSponsorshipIds())
                    ->with(['fosterGuardian', 'student', 'contributions'])
            )
            ->emptyStateHeading('Tidak ada tagihan wali asuh yang tertunggak')
            ->emptyStateDescription('Semua siklus berjalan sudah disetor. Barakallahu fiikum.')
            ->columns([
                Tables\Columns\TextColumn::make('fosterGuardian.name')
                    ->label('Wali Asuh')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (FosterSponsorship $record): ?string => $record->fosterGuardian?->phone ?: 'Tanpa nomor WA'),
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri Penerima')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('period_label')
                    ->label('Periode')
                    ->state(fn (FosterSponsorship $record): string => $record->periodLabel())
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('outstanding')
                    ->label('Kurang Bayar')
                    ->state(fn (FosterSponsorship $record): int => $record->outstandingInPeriod())
                    ->money('IDR')
                    ->weight('medium')
                    ->color('danger'),
                Tables\Columns\TextColumn::make('due')
                    ->label('Jatuh Tempo')
                    ->state(fn (FosterSponsorship $record): ?string => $record->dueDateFor()?->translatedFormat('d M Y'))
                    ->placeholder('—')
                    ->description(fn (FosterSponsorship $record): string => static::scheduleLabel($reminders, $record)),
                Tables\Columns\TextColumn::make('last_reminder_at')
                    ->label('Reminder Terakhir')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum pernah')
                    ->description(fn (FosterSponsorship $record): ?string => $record->reminder_count > 0
                        ? "{$record->reminder_count}× dikirim"
                        : null),
            ])
            ->filters([
                Tables\Filters\Filter::make('due_today')
                    ->label('Hanya yang jatuh jadwal hari ini')
                    ->query(fn ($query) => $query->whereIn(
                        'id',
                        $reminders->dueForScheduledReminder()->pluck('id')->all()
                    )),
            ])
            ->actions([
                FosterSponsorshipResource::remindAction(),
            ])
            ->bulkActions([
                FosterSponsorshipResource::remindBulkAction(),
            ])
            ->defaultSort('last_reminder_at');
    }

    /**
     * Keterangan singkat posisi tagihan terhadap jadwal reminder otomatis.
     */
    protected static function scheduleLabel(FosterReminderService $reminders, FosterSponsorship $record): string
    {
        $days = $reminders->daysUntilDue($record);

        if ($days === null) {
            return 'Insidental — kirim manual';
        }

        $posisi = match (true) {
            $days > 0 => "{$days} hari lagi",
            $days === 0 => 'Jatuh tempo hari ini',
            default => abs($days).' hari terlambat',
        };

        return $reminders->isOnScheduleToday($record)
            ? $posisi.' · jadwal kirim hari ini'
            : $posisi;
    }
}
