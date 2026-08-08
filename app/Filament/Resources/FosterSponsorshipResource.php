<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\FosterSponsorshipResource\Pages;
use App\Filament\Resources\FosterSponsorshipResource\RelationManagers;
use App\Models\FosterSponsorship;
use App\Services\FosterReminderService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Data Santri Penerima GOTAPS — pasangan wali asuh ↔ santri beserta
 * nominal, siklus, dan jejak setorannya.
 */
class FosterSponsorshipResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = FosterSponsorship::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Humas';

    protected static ?string $modelLabel = 'Santri Penerima';

    protected static ?string $pluralModelLabel = 'Data Santri Penerima';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Pasangan Asuh')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('foster_guardian_id')
                            ->label('Wali Asuh')
                            ->relationship('fosterGuardian', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('student_id')
                            ->label('Santri Penerima')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ]),
                Forms\Components\Section::make('Pembiayaan')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('amount')
                            ->label('Nominal per Siklus')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->required(),
                        Forms\Components\Select::make('cycle')
                            ->label('Siklus')
                            ->options(FosterSponsorship::cycleOptions())
                            ->default('bulanan')
                            ->required()
                            ->native(false)
                            ->helperText('Siklus "Insidental" tidak masuk reminder otomatis.'),
                        Forms\Components\TextInput::make('due_day')
                            ->label('Tanggal Jatuh Tempo')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(28)
                            ->default(10)
                            ->helperText('Maksimal 28 agar tetap valid di bulan Februari.'),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(FosterSponsorship::statusOptions())
                            ->default('aktif')
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Mulai')
                            ->default(now())
                            ->required(),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Selesai')
                            ->helperText('Kosongkan bila berjalan terus.'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['contributions', 'fosterGuardian', 'student']))
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri Penerima')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('fosterGuardian.name')
                    ->label('Wali Asuh')
                    ->searchable()
                    ->sortable()
                    ->description(fn (FosterSponsorship $record): ?string => $record->fosterGuardian?->code),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('cycle')
                    ->label('Siklus')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => FosterSponsorship::cycleOptions()[$state] ?? (string) $state)
                    ->color('gray'),
                Tables\Columns\TextColumn::make('period_status')
                    ->label('Siklus Berjalan')
                    ->state(fn (FosterSponsorship $record): string => $record->outstandingInPeriod() === 0
                        ? 'Lunas '.$record->periodLabel()
                        : 'Kurang Rp'.number_format((float) $record->outstandingInPeriod(), 0, ',', '.'))
                    ->badge()
                    ->color(fn (FosterSponsorship $record): string => $record->outstandingInPeriod() === 0 ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => FosterSponsorship::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'aktif' => 'success',
                        'tertunda' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('last_reminder_at')
                    ->label('Reminder WA Terakhir')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum pernah')
                    ->description(fn (FosterSponsorship $record): ?string => $record->reminder_count > 0
                        ? "{$record->reminder_count}× dikirim"
                        : null)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('foster_guardian_id')
                    ->label('Wali Asuh')
                    ->relationship('fosterGuardian', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(FosterSponsorship::statusOptions()),
                Tables\Filters\SelectFilter::make('cycle')
                    ->label('Siklus')
                    ->options(FosterSponsorship::cycleOptions()),
            ])
            ->actions([
                static::remindAction(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    static::remindBulkAction(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Aksi kirim reminder WA satuan — dipakai ulang oleh halaman Reminder Wali Asuh.
     */
    public static function remindAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('remind')
            ->label('Kirim Reminder WA')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('gray')
            ->visible(fn (FosterSponsorship $record): bool => filled($record->fosterGuardian?->phone))
            ->requiresConfirmation()
            ->modalDescription(fn (FosterSponsorship $record, FosterReminderService $reminders): string => $reminders->messageFor($record))
            ->action(function (FosterSponsorship $record, FosterReminderService $reminders): void {
                static::notifyReminderResult($reminders->remind($record));
            });
    }

    /**
     * Aksi kirim reminder WA massal — dipakai ulang oleh halaman Reminder Wali Asuh.
     */
    public static function remindBulkAction(): Tables\Actions\BulkAction
    {
        return Tables\Actions\BulkAction::make('remindBulk')
            ->label('Kirim Reminder WA')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('gray')
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, FosterReminderService $reminders): void {
                $totals = $records->reduce(function (array $carry, FosterSponsorship $sponsorship) use ($reminders): array {
                    $result = $reminders->remind($sponsorship);

                    return [
                        'sent' => $carry['sent'] + $result['sent'],
                        'failed' => $carry['failed'] + $result['failed'],
                    ];
                }, ['sent' => 0, 'failed' => 0]);

                static::notifyReminderResult($totals);
            });
    }

    /** @param  array{sent: int, failed: int}  $result */
    public static function notifyReminderResult(array $result): void
    {
        $total = $result['sent'] + $result['failed'];

        if ($total === 0) {
            Notification::make()
                ->title('Tidak ada wali asuh dengan nomor WA yang bisa dihubungi.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title("Reminder terkirim ke {$result['sent']} dari {$total} wali asuh.")
            ->body($result['failed'] > 0 ? "{$result['failed']} nomor gagal dikirim — cek pengaturan Watzap atau log aplikasi." : null)
            ->color($result['failed'] > 0 ? 'warning' : 'success')
            ->send();
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ContributionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFosterSponsorships::route('/'),
            'create' => Pages\CreateFosterSponsorship::route('/create'),
            'edit' => Pages\EditFosterSponsorship::route('/{record}/edit'),
        ];
    }
}
