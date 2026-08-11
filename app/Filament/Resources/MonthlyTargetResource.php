<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\MonthlyTargetResource\Pages;
use App\Filament\Resources\MonthlyTargetResource\RelationManagers;
use App\Models\MonthlyTarget;
use App\Models\QuranClass;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Target Bulanan halaqah Qur'an beserta capaian tiap santrinya.
 */
class MonthlyTargetResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = MonthlyTarget::class;

    protected static ?string $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Target Bulanan';

    protected static ?string $pluralModelLabel = 'Target Bulanan';

    protected static ?int $navigationSort = 8;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Target')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('quran_class_id')
                            ->label('Kelas Qur\'an')
                            ->relationship('quranClass', 'name')
                            ->getOptionLabelFromRecordUsing(fn (QuranClass $record): string => $record->full_name)
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Select::make('month')
                            ->label('Bulan')
                            ->options(MonthlyTarget::monthOptions())
                            ->default(fn (): int => (int) now()->month)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('year')
                            ->label('Tahun')
                            ->numeric()
                            ->minValue(2020)
                            ->maxValue(2100)
                            ->default(fn (): int => (int) now()->year)
                            ->required(),
                        Forms\Components\Select::make('semester')
                            ->label('Semester')
                            ->options(MonthlyTarget::semesterOptions())
                            ->native(false)
                            ->helperText('Ikuti kop lembar rekap; tidak dihitung otomatis dari bulan.'),
                        Forms\Components\Textarea::make('target')
                            ->label('Catatan Target Kelas')
                            ->placeholder('Opsional — target tiap santri diisi pada tabel Capaian Santri.')
                            ->rows(2)
                            ->columnSpanFull(),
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with('quranClass.teacher'))
            ->columns([
                Tables\Columns\TextColumn::make('quranClass.name')
                    ->label('Kelas Qur\'an')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (MonthlyTarget $record): ?string => $record->quranClass?->teacher?->name),
                Tables\Columns\TextColumn::make('period')
                    ->label('Periode')
                    ->state(fn (MonthlyTarget $record): string => $record->period_label)
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('achievements_count')
                    ->label('Santri')
                    ->counts('achievements')
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('tahsin_tercapai')
                    ->label('Tahsin Tercapai')
                    ->state(fn (MonthlyTarget $record): int => $record->achievements()
                        ->whereIn('tahsin_status', ['tercapai', 'terlampaui'])
                        ->count())
                    ->badge()
                    ->color('success')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('tahfidz_tercapai')
                    ->label('Tahfidz Tercapai')
                    ->state(fn (MonthlyTarget $record): int => $record->achievements()
                        ->whereIn('tahfidz_status', ['tercapai', 'terlampaui'])
                        ->count())
                    ->badge()
                    ->color('success')
                    ->alignCenter(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('quran_class_id')
                    ->label('Kelas Qur\'an')
                    ->relationship('quranClass', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('month')
                    ->label('Bulan')
                    ->options(MonthlyTarget::monthOptions()),
                Tables\Filters\SelectFilter::make('year')
                    ->label('Tahun')
                    ->options(fn (): array => MonthlyTarget::query()
                        ->distinct()
                        ->orderByDesc('year')
                        ->pluck('year', 'year')
                        ->all()),
            ])
            ->actions([
                Tables\Actions\Action::make('prepare')
                    ->label('Siapkan Santri')
                    ->icon('heroicon-o-user-plus')
                    ->color('gray')
                    ->visible(fn (): bool => ! self::isOrtuPanel())
                    ->requiresConfirmation()
                    ->modalDescription('Menambahkan baris capaian untuk santri halaqah yang belum punya baris. Baris yang sudah terisi tidak diubah.')
                    ->action(function (MonthlyTarget $record): void {
                        $added = $record->prepareAchievements();

                        Notification::make()
                            ->title($added > 0
                                ? "{$added} santri disiapkan."
                                : 'Seluruh santri halaqah sudah punya baris capaian.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('cetak')
                    ->label('Cetak Rekap')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (MonthlyTarget $record): string => route('quran.capaian', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('year', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Panel guru: hanya target halaqah yang diampu sendiri.
        if ($user && ! $user->isSuperAdmin() && self::isGuruPanel()) {
            return $query->whereHas('quranClass', fn (Builder $q) => $q->where('teacher_id', $user->id));
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\AchievementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMonthlyTargets::route('/'),
            'create' => Pages\CreateMonthlyTarget::route('/create'),
            'edit' => Pages\EditMonthlyTarget::route('/{record}/edit'),
        ];
    }
}
