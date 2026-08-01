<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\TeacherAttendanceResource\Pages;
use App\Filament\Resources\TeacherAttendanceResource\RelationManagers\DaysRelationManager;
use App\Models\TeacherAttendancePeriod;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Jurnal Kehadiran Asatidzah — satu lembar per guru per siklus 26 s.d. 25.
 */
class TeacherAttendanceResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = TeacherAttendancePeriod::class;

    protected static ?string $navigationIcon = 'heroicon-o-finger-print';

    protected static ?string $navigationGroup = 'Kepegawaian';

    protected static ?string $modelLabel = 'Jurnal Kehadiran Asatidzah';

    protected static ?string $pluralModelLabel = 'Jurnal Kehadiran Asatidzah';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Periode')
                    ->description('Siklus berjalan tanggal 26 sampai 25 bulan berikutnya, bukan bulan kalender.')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Nama Asatidzah')
                            ->relationship('user', 'name',
                                fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin']))
                            ->searchable()
                            ->preload()
                            ->required()
                            // Di panel guru, lembar selalu milik yang login.
                            ->default(fn () => self::isGuruPanel() ? auth()->id() : null)
                            ->disabled(fn () => self::isGuruPanel())
                            ->dehydrated(),
                        Forms\Components\DatePicker::make('period_start')
                            ->label('Mulai')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->required()
                            ->default(fn (): string => TeacherAttendancePeriod::boundsFor(now())[0]->toDateString())
                            ->live()
                            // Akhir siklus mengikuti awalnya; diisikan otomatis
                            // agar tanggal 25 tidak perlu dihitung sendiri.
                            ->afterStateUpdated(function ($state, Forms\Set $set): void {
                                if (blank($state)) {
                                    return;
                                }

                                $set('period_end', TeacherAttendancePeriod::boundsFor(Carbon::parse($state))[1]->toDateString());
                            }),
                        Forms\Components\DatePicker::make('period_end')
                            ->label('Sampai')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->required()
                            ->default(fn (): string => TeacherAttendancePeriod::boundsFor(now())[1]->toDateString()),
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
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Nama Asatidzah')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Periode')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('days_count')
                    ->label('Hari Terisi')
                    ->counts('days')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('izin_sakit')
                    ->label('Izin/Sakit')
                    ->state(fn (TeacherAttendancePeriod $record): int => $record->recap()['izin_sakit'])
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
                Tables\Columns\TextColumn::make('terlambat')
                    ->label('Terlambat')
                    ->state(fn (TeacherAttendancePeriod $record): int => $record->recap()['terlambat'])
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'danger' : 'gray'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Nama Asatidzah')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->visible(fn (): bool => ! self::isGuruPanel()),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Isi Jurnal'),
                Tables\Actions\Action::make('cetak')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (TeacherAttendancePeriod $record): string => route('kehadiran-asatidzah.cetak', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('period_start', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('days');
        $user = auth()->user();

        if (! $user || $user->isSuperAdmin()) {
            return $query;
        }

        // Jurnal kehadiran bersifat pribadi: guru hanya melihat miliknya.
        return $query->where('user_id', $user->id);
    }

    public static function getRelations(): array
    {
        return [
            DaysRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeacherAttendances::route('/'),
            'create' => Pages\CreateTeacherAttendance::route('/create'),
            'edit' => Pages\EditTeacherAttendance::route('/{record}/edit'),
        ];
    }
}
